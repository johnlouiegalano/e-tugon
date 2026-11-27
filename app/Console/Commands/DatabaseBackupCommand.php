<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class DatabaseBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup
                            {--connection= : Database connection name (defaults to database.default)}
                            {--force-pdo : Force the PHP/PDO SQL dump fallback for MySQL/MariaDB}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup the e-Tugon database to storage/app/backups and prune backups older than 14 days.';

    private const RETENTION_DAYS = 14;

    public function handle(): int
    {
        $connectionName = (string) ($this->option('connection') ?: config('database.default'));
        $config = config("database.connections.{$connectionName}");

        if (! is_array($config)) {
            $this->error("Database connection [{$connectionName}] is not configured.");

            return self::FAILURE;
        }

        $driver = strtolower((string) ($config['driver'] ?? $connectionName));
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $timestamp = now()->format('Y-m-d_His');

        try {
            $backupPath = match ($driver) {
                'sqlite' => $this->backupSqlite($connectionName, $config, $backupDir, $timestamp),
                'mysql', 'mariadb' => $this->backupMySql($connectionName, $config, $backupDir, $timestamp),
                default => throw new RuntimeException("Unsupported database driver [{$driver}] for db:backup."),
            };
        } catch (\Throwable $e) {
            $this->error("Database backup failed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $prunedCount = $this->pruneExpiredBackups($backupDir);

        $this->info("Database backup created: {$backupPath} (pruned {$prunedCount} old backup(s)).");

        return self::SUCCESS;
    }

    /**
     * Copy the SQLite database file (or export an in-memory SQLite database via VACUUM INTO).
     *
     * @param  array<string, mixed>  $config
     */
    private function backupSqlite(string $connectionName, array $config, string $backupDir, string $timestamp): string
    {
        $targetPath = $backupDir . DIRECTORY_SEPARATOR . "e_tugon_{$timestamp}.sqlite";
        $database = (string) ($config['database'] ?? '');

        if ($database === ':memory:') {
            $pdo = DB::connection($connectionName)->getPdo();

            if (! $pdo->inTransaction()) {
                $pdo->exec('VACUUM INTO ' . $pdo->quote($targetPath));

                return $targetPath;
            }

            $this->cloneSqliteViaPdo($pdo, $targetPath);

            return $targetPath;
        }

        $sourcePath = $database !== '' && is_file($database)
            ? $database
            : database_path($database ?: 'database.sqlite');

        if (! is_file($sourcePath)) {
            throw new RuntimeException("SQLite database file not found at [{$sourcePath}].");
        }

        if (! File::copy($sourcePath, $targetPath)) {
            throw new RuntimeException("Unable to copy SQLite database to [{$targetPath}].");
        }

        return $targetPath;
    }

    /**
     * Clone an in-memory SQLite database into a file when an active transaction prevents VACUUM INTO.
     */
    private function cloneSqliteViaPdo(PDO $source, string $targetPath): void
    {
        if (is_file($targetPath)) {
            File::delete($targetPath);
        }

        $dest = new PDO('sqlite:' . $targetPath);
        $dest->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $dest->exec('PRAGMA foreign_keys = OFF;');

        $schemaStmt = $source->query(
            "SELECT type, name, sql FROM sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%' ORDER BY CASE type WHEN 'table' THEN 1 ELSE 2 END"
        );
        $objects = $schemaStmt ? $schemaStmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $dest->beginTransaction();

        try {
            foreach ($objects as $obj) {
                if (($obj['type'] ?? '') !== 'table') {
                    continue;
                }

                $dest->exec((string) $obj['sql']);
                $quotedTable = '"' . str_replace('"', '""', (string) $obj['name']) . '"';
                $rowsStmt = $source->query("SELECT * FROM {$quotedTable}");

                if (! $rowsStmt) {
                    continue;
                }

                while (($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $cols = array_map(
                        static fn (string $c): string => '"' . str_replace('"', '""', $c) . '"',
                        array_keys($row)
                    );
                    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
                    $insertStmt = $dest->prepare(
                        sprintf('INSERT INTO %s (%s) VALUES (%s)', $quotedTable, implode(', ', $cols), $placeholders)
                    );
                    $insertStmt->execute(array_values($row));
                }
            }

            foreach ($objects as $obj) {
                if (($obj['type'] ?? '') !== 'table') {
                    $dest->exec((string) $obj['sql']);
                }
            }

            $dest->commit();
        } catch (\Throwable $e) {
            if ($dest->inTransaction()) {
                $dest->rollBack();
            }
            unset($dest);

            throw $e;
        }

        unset($dest);
    }

    /**
     * Dump MySQL/MariaDB via mysqldump when available, falling back to a safe PHP/PDO SQL dump.
     *
     * @param  array<string, mixed>  $config
     */
    private function backupMySql(string $connectionName, array $config, string $backupDir, string $timestamp): string
    {
        $targetPath = $backupDir . DIRECTORY_SEPARATOR . "e_tugon_{$timestamp}.sql";

        if (! $this->option('force-pdo') && $this->tryMysqldump($config, $targetPath)) {
            return $targetPath;
        }

        if (is_file($targetPath)) {
            File::delete($targetPath);
        }

        $pdo = DB::connection($connectionName)->getPdo();
        $this->dumpMySqlViaPdo($pdo, $targetPath, (string) ($config['database'] ?? 'e_tugon'));

        return $targetPath;
    }

    /**
     * Attempt to run mysqldump safely via Symfony Process without exposing credentials in CLI arguments.
     *
     * @param  array<string, mixed>  $config
     */
    private function tryMysqldump(array $config, string $targetPath): bool
    {
        $binary = (new ExecutableFinder())->find('mysqldump');
        if ($binary === null) {
            return false;
        }

        $database = (string) ($config['database'] ?? '');
        if ($database === '') {
            return false;
        }

        $args = [
            $binary,
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--result-file=' . $targetPath,
        ];

        $socket = (string) ($config['unix_socket'] ?? '');
        if ($socket !== '') {
            $args[] = '--socket=' . $socket;
        } else {
            $args[] = '--host=' . ((string) ($config['host'] ?? '127.0.0.1'));
            $args[] = '--port=' . ((string) ($config['port'] ?? '3306'));
        }

        $username = (string) ($config['username'] ?? '');
        if ($username !== '') {
            $args[] = '--user=' . $username;
        }

        $args[] = $database;

        $env = [];
        $password = (string) ($config['password'] ?? '');
        if ($password !== '') {
            $env['MYSQL_PWD'] = $password;
        }

        try {
            $process = new Process($args, null, $env, null, 120);
            $process->run();

            return $process->isSuccessful() && is_file($targetPath) && filesize($targetPath) > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Generate a portable SQL dump using PDO when mysqldump is unavailable.
     */
    public function dumpMySqlViaPdo(PDO $pdo, string $targetPath, string $databaseName = 'e_tugon'): void
    {
        $handle = fopen($targetPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Unable to open [{$targetPath}] for writing.");
        }

        try {
            fwrite($handle, "-- e-Tugon Automated Database Backup\n");
            fwrite($handle, "-- Database: {$databaseName}\n");
            fwrite($handle, '-- Generated: ' . now()->toDateTimeString() . "\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt ? $tablesStmt->fetchAll(PDO::FETCH_NUM) : [];

            foreach ($tables as $tableRow) {
                $table = (string) ($tableRow[0] ?? '');
                if ($table === '') {
                    continue;
                }

                $quotedTable = '`' . str_replace('`', '``', $table) . '`';
                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");

                $createStmt = $pdo->query("SHOW CREATE TABLE {$quotedTable}");
                $createRow = $createStmt ? $createStmt->fetch(PDO::FETCH_NUM) : false;
                if (is_array($createRow) && isset($createRow[1])) {
                    fwrite($handle, $createRow[1] . ";\n\n");
                }

                $rowsStmt = $pdo->query("SELECT * FROM {$quotedTable}");
                if (! $rowsStmt) {
                    continue;
                }

                while (($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $columns = array_map(
                        static fn (string $col): string => '`' . str_replace('`', '``', $col) . '`',
                        array_keys($row)
                    );
                    $values = array_map(
                        fn (mixed $value): string => $this->quoteSqlValue($pdo, $value),
                        array_values($row)
                    );

                    fwrite(
                        $handle,
                        sprintf(
                            "INSERT INTO %s (%s) VALUES (%s);\n",
                            $quotedTable,
                            implode(', ', $columns),
                            implode(', ', $values)
                        )
                    );
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    /**
     * Safely quote scalar or null PHP values for SQL INSERT statements.
     */
    private function quoteSqlValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $quoted = $pdo->quote((string) $value);

        return $quoted !== false
            ? $quoted
            : "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $value) . "'";
    }

    /**
     * Delete e_tugon_* backup files older than 14 days.
     */
    private function pruneExpiredBackups(string $backupDir): int
    {
        $cutoff = now()->subDays(self::RETENTION_DAYS)->getTimestamp();
        $pruned = 0;

        foreach (File::files($backupDir) as $file) {
            $name = $file->getFilename();
            $isBackupArtifact = str_starts_with($name, 'e_tugon_')
                && (str_ends_with($name, '.sql') || str_ends_with($name, '.sqlite'));

            if ($isBackupArtifact && $file->getMTime() < $cutoff) {
                if (File::delete($file->getPathname())) {
                    $pruned++;
                }
            }
        }

        return $pruned;
    }
}
