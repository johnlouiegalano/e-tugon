<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'role_id',
    'name',
    'first_name',
    'middle_name',
    'last_name',
    'email',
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
    use HasFactory, Notifiable;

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
}
