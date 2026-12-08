<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'role_id',
    'name',
    'first_name',
    'middle_name',
    'last_name',
    'email',
    'avatar',
    'password',
    'contact_number',
    'purok',
    'purok_clearance_path',
    'otp_code',
    'otp_expires_at',
    'privacy_accepted_at',
    'account_status',
])]
#[Hidden(['password', 'remember_token', 'otp_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, Prunable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'account_status' => 'Active',
        'must_change_password' => false,
    ];

    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(30));
    }

    protected function pruning(): void
    {
        $this->deleteStoredFiles();
    }

    public function deleteStoredFiles(): void
    {
        $clearancePath = $this->purok_clearance_path;
        if (
            is_string($clearancePath)
            && $clearancePath !== ''
            && str_starts_with($clearancePath, 'clearances/')
            && ! str_contains($clearancePath, '..')
        ) {
            Storage::disk('local')->delete($clearancePath);
        }

        $avatarPath = $this->avatar;
        if (
            is_string($avatarPath)
            && $avatarPath !== ''
            && str_starts_with($avatarPath, 'avatars/')
            && ! str_contains($avatarPath, '..')
        ) {
            Storage::disk('public')->delete($avatarPath);
        }
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function isPrimaryAdmin(): bool
    {
        $adminEmail = strtolower(trim((string) config('app.admin_email')));

        return $adminEmail !== '' && strtolower((string) $this->email) === $adminEmail;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? asset('storage/' . $this->avatar) : null;
    }

    public function initials(): string
    {
        $source = trim((string) ($this->name ?: $this->email ?: 'U'));
        $parts = preg_split('/\s+/', $source, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
        }

        return strtoupper(mb_substr($source, 0, 2));
    }
}
