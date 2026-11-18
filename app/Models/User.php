<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, Prunable;

    /**
     * Get the prunable model query for accounts soft-deleted for 30 or more days.
     */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(30));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    /**
     * Determine whether this user matches the configured primary System Administrator email.
     */
    public function isPrimaryAdmin(): bool
    {
        $adminEmail = strtolower(trim((string) config('app.admin_email')));

        return $adminEmail !== '' && strtolower((string) $this->email) === $adminEmail;
    }

    /**
     * Get the public storage URL for the user's profile avatar, or null if unset.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? asset('storage/' . $this->avatar) : null;
    }

    /**
     * Get up to two uppercase initials for the user's avatar fallback badge.
     */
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
