<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\CheckRole;
use App\Mail\OtpVerificationMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return $user->account_status === 'Pending Approval'
                ? redirect()->route('account.pending')
                : redirect()->route('dashboard');
        }

        $devOtp = app()->environment(['local', 'testing']) && config('mail.default') === 'log'
            ? $user->otp_code
            : null;

        return view('auth.verify-otp', compact('user', 'devOtp'));
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return $user->account_status === 'Pending Approval'
                ? redirect()->route('account.pending')
                : redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ]);

        if ($user->otp_code === null || $user->otp_expires_at === null) {
            return back()->withErrors([
                'otp_code' => 'No active verification code was found. Please click Resend Code.',
            ]);
        }

        if ($user->otp_expires_at->isPast()) {
            return back()->withErrors([
                'otp_code' => 'This verification code has expired. Please request a new code.',
            ]);
        }

        if (! hash_equals((string) $user->otp_code, (string) $validated['otp_code'])) {
            return back()->withErrors([
                'otp_code' => 'The 6-digit verification code is incorrect.',
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ])->save();

        return $user->account_status === 'Active'
            ? redirect()->route('dashboard')
            : redirect()->route('account.pending');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return $user->account_status === 'Pending Approval'
                ? redirect()->route('account.pending')
                : redirect()->route('dashboard');
        }

        $otpCode = (string) random_int(100000, 999999);

        $user->update([
            'otp_code' => $otpCode,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        Mail::to($user->email)->send(new OtpVerificationMail($user->name, $otpCode));

        return back()->with('success', 'A new 6-digit verification code has been sent to your email.');
    }

    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->account_status !== 'Active' && $user->account_status !== 'Pending Approval') {
            return CheckRole::logoutInactiveUser($request);
        }

        if ($user->email_verified_at === null && $user->otp_code !== null) {
            return redirect()->route('otp.notice');
        }

        if ($user->account_status === 'Active') {
            return redirect()->route('dashboard');
        }

        return view('auth.pending-approval', compact('user'));
    }
}
