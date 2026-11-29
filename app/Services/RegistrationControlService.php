<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class RegistrationControlService
{
    public const DEFAULT_MESSAGE = 'New resident registration is temporarily paused by Barangay Dahican administration. Existing users may continue signing in normally.';

    private const STATE_FILE = 'registration_control.json';

    public function isPaused(): bool
    {
        return $this->getState()['paused'];
    }

    /**
     * @return array{paused: bool, message: string, updated_by: ?string, updated_at: ?string}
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
            'paused' => (bool) ($decoded['paused'] ?? false),
            'message' => $message !== '' ? $message : self::DEFAULT_MESSAGE,
            'updated_by' => $updatedBy !== '' ? $updatedBy : null,
            'updated_at' => $updatedAt !== '' ? $updatedAt : null,
        ];
    }

    public function pause(string $message, string $actorName): void
    {
        $cleanMessage = trim($message);
        $cleanActor = trim($actorName);

        $this->writeState([
            'paused' => true,
            'message' => $cleanMessage !== '' ? $cleanMessage : self::DEFAULT_MESSAGE,
            'updated_by' => $cleanActor !== '' ? $cleanActor : 'System Administrator',
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function reopen(string $actorName): void
    {
        $current = $this->getState();
        $cleanActor = trim($actorName);

        $this->writeState([
            'paused' => false,
            'message' => $current['message'],
            'updated_by' => $cleanActor !== '' ? $cleanActor : 'System Administrator',
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return array{paused: bool, message: string, updated_by: null, updated_at: null}
     */
    private function defaultState(): array
    {
        return [
            'paused' => false,
            'message' => self::DEFAULT_MESSAGE,
            'updated_by' => null,
            'updated_at' => null,
        ];
    }

    /**
     * @param  array{paused: bool, message: string, updated_by: ?string, updated_at: ?string}  $payload
     */
    private function writeState(array $payload): void
    {
        Storage::disk('local')->put(
            self::STATE_FILE,
            (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
