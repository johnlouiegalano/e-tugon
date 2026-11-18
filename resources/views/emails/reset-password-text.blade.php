@php($recipientName = filled($user->first_name ?? null) ? $user->first_name : ($user->name ?? 'Resident'))
Hello {!! $recipientName !!},

We received a request to reset the password for your e-Tugon account.

Reset your password using the link below:
{!! $resetUrl !!}

This password reset link will expire in {{ $expireMinutes }} {{ \Illuminate\Support\Str::plural('minute', $expireMinutes) }}.

If you did not request a password reset, no further action is needed.

Regards,
e-Tugon • Barangay Dahican, City of Mati
