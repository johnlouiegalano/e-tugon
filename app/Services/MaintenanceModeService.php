<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class MaintenanceModeService
{
    public const DEFAULT_MESSAGE = 'e-Tugon is currently undergoing scheduled system maintenance to improve barangay service delivery. Normal portal operations will resume shortly.';

    private const STATE_FILE = 'maintenance_mode.json';

    public function isEnabled(): bool
    {
        return $this->getState()['enabled'];
    }

    /**
     * @return array{enabled: bool, message: string, updated_by: ?string, updated_at: ?string}
     */
    public function getState(): array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::STATE_FILE)) {
            return $this->defaultState();
        }

        $raw = $disk->get(self::STATE_FILE);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($decoded)) {
            return $this->defaultState();
        }

        $message = trim((string) ($decoded['message'] ?? ''));
        $updatedBy = isset($decoded['updated_by']) ? trim((string) $decoded['updated_by']) : '';
        $updatedAt = isset($decoded['updated_at']) ? trim((string) $decoded['updated_at']) : '';

        return [
            'enabled' => (bool) ($decoded['enabled'] ?? false),
            'message' => $message !== '' ? $message : self::DEFAULT_MESSAGE,
            'updated_by' => $updatedBy !== '' ? $updatedBy : null,
            'updated_at' => $updatedAt !== '' ? $updatedAt : null,
        ];
    }

    public function enable(string $message, string $actorName): void
    {
        $cleanMessage = trim($message);
        $cleanActor = trim($actorName);

        $this->writeState([
            'enabled' => true,
            'message' => $cleanMessage !== '' ? $cleanMessage : self::DEFAULT_MESSAGE,
            'updated_by' => $cleanActor !== '' ? $cleanActor : 'System Administrator',
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function disable(string $actorName): void
    {
        $current = $this->getState();
        $cleanActor = trim($actorName);

        $this->writeState([
            'enabled' => false,
            'message' => $current['message'],
            'updated_by' => $cleanActor !== '' ? $cleanActor : 'System Administrator',
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return array{enabled: bool, message: string, updated_by: null, updated_at: null}
     */
    private function defaultState(): array
    {
        return [
            'enabled' => false,
            'message' => self::DEFAULT_MESSAGE,
            'updated_by' => null,
            'updated_at' => null,
        ];
    }

    /**
     * @param  array{enabled: bool, message: string, updated_by: ?string, updated_at: ?string}  $payload
     */
    private function writeState(array $payload): void
    {
        Storage::disk('local')->put(
            self::STATE_FILE,
            (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
