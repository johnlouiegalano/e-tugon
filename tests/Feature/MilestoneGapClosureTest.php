<?php

namespace Tests\Feature;

use App\Console\Commands\DatabaseBackupCommand;
use App\Models\Assignment;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Mockery;
use PDO;
use PDOStatement;
use Tests\TestCase;

class MilestoneGapClosureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Track backup files that existed prior to a test so only test artifacts are cleaned up.
     *
     * @var array<int, string>
     */
    private array $preExistingBackups = [];

    protected function setUp(): void
    {
        parent::setUp();

        $backupDir = storage_path('app/backups');
        $this->preExistingBackups = is_dir($backupDir)
            ? array_map(static fn ($f) => $f->getPathname(), File::files($backupDir))
            : [];
    }

    protected function tearDown(): void
    {
        $backupDir = storage_path('app/backups');
        if (is_dir($backupDir)) {
            foreach (File::files($backupDir) as $file) {
                if (! in_array($file->getPathname(), $this->preExistingBackups, true)) {
                    File::delete($file->getPathname());
                }
            }
        }

        parent::tearDown();
    }

    /**
     * @return array<string, Role>
     */
    private function seedRoles(): array
    {
        return [
            'admin'    => Role::firstOrCreate(['role_name' => 'Administrator'], ['description' => 'System admin']),
            'official' => Role::firstOrCreate(['role_name' => 'Barangay Official'], ['description' => 'Official']),
            'staff'    => Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Staff']),
            'tanod'    => Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Tanod']),
            'resident' => Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Resident']),
        ];
    }

    public function test_unable_to_complete_requires_remarks_and_notifies_assigning_staff_or_all_active_staff(): void
    {
        Config::set('app.admin_email', 'admin@etugon.test');
        $roles = $this->seedRoles();

        $admin = User::factory()->create([
            'role_id' => $roles['admin']->role_id,
            'email' => 'admin@etugon.test',
            'account_status' => 'Active',
        ]);
        $staffAssigner = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'name' => 'Staff Assigner',
            'account_status' => 'Active',
        ]);
        $otherActiveStaff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'name' => 'Staff Secondary',
            'account_status' => 'Active',
        ]);
        $suspendedStaff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Suspended',
        ]);
        $tanod = User::factory()->create([
            'role_id' => $roles['tanod']->role_id,
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);

        $category = Category::create([
            'category_name' => 'Road Hazard / Obstruction',
            'description' => 'Road hazard',
            'is_active' => true,
        ]);

        $assignedTicket = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00901',
            'title' => 'Fallen acacia tree blocking lane',
            'description' => 'Requires chainsaw equipment',
            'location' => 'Purok 3 - Riverside',
            'contact_number' => '09171234567',
            'status' => 'Assigned',
        ]);

        Assignment::create([
            'request_id' => $assignedTicket->request_id,
            'assigned_to' => $tanod->id,
            'assigned_by' => $staffAssigner->id,
            'instructions' => 'Clear fallen branches.',
            'assignment_status' => 'Assigned',
        ]);

        // Verify Tanod UI binds required attribute & helper text for Unable to Complete
        $this->actingAs($tanod)
            ->get(route('tanod.dashboard'))
            ->assertOk()
            ->assertSee('x-bind:required="selectedStatus === \'Unable to Complete\'"', false)
            ->assertSee('Remarks required for Unable to Complete');

        // 1. Blank/whitespace remarks fail BR-09 validation
        $this->actingAs($tanod)
            ->from(route('tanod.dashboard'))
            ->patch(route('requests.updateStatus', $assignedTicket), [
                'submitted_request_id' => $assignedTicket->request_id,
                'status' => 'Unable to Complete',
                'remarks' => '   ',
            ])
            ->assertRedirect(route('tanod.dashboard'))
            ->assertSessionHasErrors([
                'remarks' => 'Please provide field assessment remarks explaining why this task is Unable to Complete (BR-09).',
            ]);

        $this->assertSame('Assigned', $assignedTicket->fresh()->status);

        // 2. Valid remarks transition ticket and notify the assigning Barangay Staff user
        $this->actingAs($tanod)
            ->patch(route('requests.updateStatus', $assignedTicket), [
                'status' => 'Unable to Complete',
                'remarks' => 'Tree trunk requires heavy city engineering crane.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('Unable to Complete', $assignedTicket->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $staffAssigner->id,
            'request_id' => $assignedTicket->request_id,
            'notification_type' => 'In-App',
            'message' => 'Escalation Alert (BR-09): ETG-2026-00901 was marked Unable to Complete. Please review and reassign.',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $otherActiveStaff->id,
            'request_id' => $assignedTicket->request_id,
            'notification_type' => 'In-App',
        ]);

        // 3. Fallback when assigned_by is null (unassigned ticket escalated) notifies all Active Barangay Staff
        $unassignedTicket = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00902',
            'title' => 'Collapsed culvert wall',
            'description' => 'Beyond barangay equipment',
            'location' => 'Purok 4',
            'contact_number' => '09171234567',
            'status' => 'Received',
        ]);

        $this->actingAs($admin)
            ->patch(route('requests.updateStatus', $unassignedTicket), [
                'status' => 'Unable to Complete',
                'remarks' => 'Needs provincial DPWH structural repair.',
            ])
            ->assertSessionHasNoErrors();

        $expectedFallbackAlert = 'Escalation Alert (BR-09): ETG-2026-00902 was marked Unable to Complete. Please review and reassign.';
        $this->assertDatabaseHas('notifications', [
            'user_id' => $staffAssigner->id,
            'request_id' => $unassignedTicket->request_id,
            'notification_type' => 'In-App',
            'message' => $expectedFallbackAlert,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $otherActiveStaff->id,
            'request_id' => $unassignedTicket->request_id,
            'notification_type' => 'In-App',
            'message' => $expectedFallbackAlert,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $suspendedStaff->id,
            'request_id' => $unassignedTicket->request_id,
        ]);
    }

    public function test_staff_dashboard_flags_and_counts_received_requests_overdue_past_24_hours(): void
    {
        $roles = $this->seedRoles();

        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);
        $category = Category::create([
            'category_name' => 'Broken Streetlight',
            'description' => 'Streetlight issue',
            'is_active' => true,
        ]);

        $overdueReceived = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00910',
            'title' => 'Overdue Unassigned Lamp',
            'description' => 'Waiting over 24 hours',
            'location' => 'Purok 1',
            'contact_number' => '09171234567',
            'status' => 'Received',
        ]);
        $overdueReceived->forceFill(['submitted_at' => now()->subHours(26)])->save();

        $freshReceived = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00911',
            'title' => 'Recent Unassigned Lamp',
            'description' => 'Submitted 3 hours ago',
            'location' => 'Purok 2',
            'contact_number' => '09171234567',
            'status' => 'Received',
        ]);
        $freshReceived->forceFill(['submitted_at' => now()->subHours(3)])->save();

        $oldAssigned = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00912',
            'title' => 'Already Dispatched Lamp',
            'description' => 'Dispatched earlier',
            'location' => 'Purok 5',
            'contact_number' => '09171234567',
            'status' => 'Assigned',
        ]);
        $oldAssigned->forceFill(['submitted_at' => now()->subHours(48)])->save();

        $response = $this->actingAs($staff)->get(route('staff.dashboard'));

        $response->assertOk();
        $response->assertViewHas('overdueCount', 1);
        $response->assertViewHas('requests', function ($requests) use ($overdueReceived, $freshReceived, $oldAssigned) {
            $overdueItem = $requests->firstWhere('request_id', $overdueReceived->request_id);
            $freshItem = $requests->firstWhere('request_id', $freshReceived->request_id);
            $assignedItem = $requests->firstWhere('request_id', $oldAssigned->request_id);

            return $overdueItem?->is_overdue === true
                && $freshItem?->is_overdue === false
                && $assignedItem?->is_overdue === false;
        });

        $response->assertSee('1 Overdue (&gt;24h)', false);
        $response->assertSee('Overdue &gt;24h', false);
        $response->assertSee('Overdue (>24h)');
    }

    public function test_official_dashboard_computes_avg_turnaround_sla_purok_breakdown_and_incident_map_pins(): void
    {
        $roles = $this->seedRoles();

        $official = User::factory()->create([
            'role_id' => $roles['official']->role_id,
            'account_status' => 'Active',
        ]);
        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);
        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);
        $category = Category::create([
            'category_name' => 'Clogged Drainage / Canal',
            'description' => 'Drainage',
            'is_active' => true,
        ]);

        // 1. With 0 resolved requests, Avg Turnaround (SLA) renders N/A
        $this->actingAs($official)
            ->get(route('official.dashboard'))
            ->assertOk()
            ->assertViewHas('avgTurnaround', 'N/A')
            ->assertSee('Avg Turnaround (SLA)')
            ->assertSee('N/A');

        // 2. Resolved in 6 hours via status_history.changed_at + Resolved in 30 hours via updated_at fallback => avg 18.0 hrs
        $ticketFast = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00921',
            'title' => 'Canal Clearing A',
            'description' => 'Cleared fast',
            'location' => 'Purok 3 - Riverside, Post #4',
            'latitude' => 6.921400,
            'longitude' => 126.254000,
            'contact_number' => '09171234567',
            'status' => 'Resolved',
        ]);
        $ticketFast->forceFill([
            'submitted_at' => '2026-11-10 08:00:00',
            'updated_at' => '2026-11-10 14:00:00',
        ])->save();

        $historyFast = StatusHistory::create([
            'request_id' => $ticketFast->request_id,
            'updated_by' => $staff->id,
            'previous_status' => 'In Progress',
            'new_status' => 'Resolved',
            'remarks' => 'Resolved on site.',
        ]);
        StatusHistory::where('history_id', $historyFast->history_id)
            ->update(['changed_at' => '2026-11-10 14:00:00']);

        $ticketFallback = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00922',
            'title' => 'Canal Clearing B',
            'description' => 'Cleared next day',
            'location' => 'purok 3 - coastal zone',
            'latitude' => 6.922500,
            'longitude' => 126.255100,
            'contact_number' => '09171234567',
            'status' => 'Resolved',
        ]);
        ServiceRequest::where('request_id', $ticketFallback->request_id)->update([
            'submitted_at' => '2026-11-11 08:00:00',
            'updated_at' => '2026-11-12 14:00:00',
        ]);

        $ticketPurok1 = ServiceRequest::create([
            'resident_id' => $resident->id,
            'category_id' => $category->category_id,
            'reference_number' => 'ETG-2026-00923',
            'title' => 'Open Culvert',
            'description' => 'Needs grate',
            'location' => 'Purok 1 - Centro',
            'contact_number' => '09171234567',
            'status' => 'Received',
        ]);
        $ticketPurok1->forceFill(['submitted_at' => '2026-11-12 09:00:00'])->save();

        $response = $this->actingAs($official)->get(route('official.dashboard'));

        $response->assertOk();
        $response->assertViewHas('avgTurnaround', '18.0 hrs');
        $response->assertViewHas('byPurok', function ($byPurok) {
            return ($byPurok['Purok 3'] ?? 0) === 2
                && ($byPurok['Purok 1'] ?? 0) === 1;
        });
        $response->assertViewHas('mapPins', fn ($pins) => $pins->count() === 2);

        $response->assertSee('18.0 hrs');
        $response->assertSee('Requests by Purok / Location');
        $response->assertSee('purokChart', false);
        $response->assertSee('Barangay Dahican Incident Map');
        $response->assertSee('2 Pinned');
        $response->assertSee('officialIncidentMap', false);

        // 3. Date filter isolating the 30-hour resolved ticket formats >=24h turnaround in days ("1.3 days")
        $filteredResponse = $this->actingAs($official)->get(route('official.dashboard', [
            'from_date' => '2026-11-11',
            'to_date' => '2026-11-12',
        ]));

        $filteredResponse->assertOk();
        $filteredResponse->assertViewHas('avgTurnaround', '1.3 days');
        $filteredResponse->assertSee('1.3 days');
    }

    public function test_database_backup_command_creates_sqlite_backup_and_prunes_files_older_than_14_days(): void
    {
        $this->seedRoles();

        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $staleBackup = $backupDir . DIRECTORY_SEPARATOR . 'e_tugon_2026-01-01_000000.sqlite';
        $recentBackup = $backupDir . DIRECTORY_SEPARATOR . 'e_tugon_2026-11-25_120000.sql';
        $tempSourceSqlite = storage_path('framework/testing/temp_source_etugon.sqlite');

        File::ensureDirectoryExists(dirname($tempSourceSqlite));
        File::put($tempSourceSqlite, 'sqlite-binary-fixture');

        Config::set('database.connections.sqlite_file_test', [
            'driver' => 'sqlite',
            'database' => $tempSourceSqlite,
        ]);

        File::put($staleBackup, 'expired-backup');
        touch($staleBackup, now()->subDays(16)->getTimestamp());

        File::put($recentBackup, '-- recent-backup');
        touch($recentBackup, now()->subDays(3)->getTimestamp());

        try {
            $this->artisan('db:backup', ['--connection' => 'sqlite_file_test'])
                ->expectsOutputToContain('Database backup created:')
                ->assertExitCode(0);

            $this->assertFileDoesNotExist($staleBackup);
            $this->assertFileExists($recentBackup);

            $createdBackups = collect(File::files($backupDir))
                ->map(static fn ($file) => $file->getPathname())
                ->filter(fn (string $path) => ! in_array($path, $this->preExistingBackups, true) && $path !== $recentBackup)
                ->values();

            $this->assertCount(1, $createdBackups);
            $backupFile = (string) $createdBackups->first();
            $this->assertMatchesRegularExpression('/e_tugon_\d{4}-\d{2}-\d{2}_\d{6}\.sqlite$/', $backupFile);
            $this->assertSame('sqlite-binary-fixture', File::get($backupFile));

            // Also verify default (:memory:) SQLite backup succeeds inside RefreshDatabase transactions
            File::delete($backupFile);
            $this->artisan('db:backup')
                ->expectsOutputToContain('Database backup created:')
                ->assertExitCode(0);
        } finally {
            File::delete($recentBackup);
            File::delete($tempSourceSqlite);
        }
    }

    public function test_database_backup_pdo_sql_fallback_and_daily_schedule_registration(): void
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);
        $sqlPath = $backupDir . DIRECTORY_SEPARATOR . 'e_tugon_2099-12-31_235959.sql';

        $tablesStmt = Mockery::mock(PDOStatement::class);
        $tablesStmt->shouldReceive('fetchAll')
            ->once()
            ->with(PDO::FETCH_NUM)
            ->andReturn([['roles']]);

        $createStmt = Mockery::mock(PDOStatement::class);
        $createStmt->shouldReceive('fetch')
            ->once()
            ->with(PDO::FETCH_NUM)
            ->andReturn(['roles', 'CREATE TABLE `roles` (`role_id` bigint unsigned NOT NULL AUTO_INCREMENT, `role_name` varchar(50) NOT NULL, `description` text)']);

        $rowsStmt = Mockery::mock(PDOStatement::class);
        $rowsStmt->shouldReceive('fetch')
            ->with(PDO::FETCH_ASSOC)
            ->andReturn(
                ['role_id' => 1, 'role_name' => 'Administrator', 'description' => null],
                false
            );

        $pdo = Mockery::mock(PDO::class);
        $pdo->shouldReceive('query')
            ->once()
            ->with("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")
            ->andReturn($tablesStmt);
        $pdo->shouldReceive('query')
            ->once()
            ->with('SHOW CREATE TABLE `roles`')
            ->andReturn($createStmt);
        $pdo->shouldReceive('query')
            ->once()
            ->with('SELECT * FROM `roles`')
            ->andReturn($rowsStmt);
        $pdo->shouldReceive('quote')
            ->with('Administrator')
            ->andReturn("'Administrator'");

        $command = app(DatabaseBackupCommand::class);
        $command->dumpMySqlViaPdo($pdo, $sqlPath, 'e_tugon');

        $this->assertFileExists($sqlPath);
        $sqlContents = (string) File::get($sqlPath);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=0;', $sqlContents);
        $this->assertStringContainsString('CREATE TABLE `roles`', $sqlContents);
        $this->assertStringContainsString("INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES (1, 'Administrator', NULL);", $sqlContents);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=1;', $sqlContents);

        // Verify daily schedule registration in routes/console.php
        $events = collect(app(Schedule::class)->events());
        $backupEvent = $events->first(static fn ($event) => str_contains((string) $event->command, 'db:backup'));

        $this->assertNotNull($backupEvent);
        $this->assertSame('0 0 * * *', $backupEvent->expression);
    }

    public function test_legacy_requests_index_replaces_incomplete_form_with_role_portal_link(): void
    {
        $roles = $this->seedRoles();
        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'account_status' => 'Active',
        ]);

        $response = $this->actingAs($resident)->get(route('requests.index'));

        $response->assertOk();
        $response->assertDontSee('id="request-form"', false);
        $response->assertSee('Open Resident Portal →');
        $response->assertSee(route('resident.dashboard'), false);
    }
}
