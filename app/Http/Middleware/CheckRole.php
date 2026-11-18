<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized access.');
        }

        if ($user->email_verified_at === null && $user->otp_code !== null) {
            return redirect()->route('otp.notice');
        }

        if ($user->account_status !== 'Active' && $user->account_status !== 'Pending Approval') {
            return self::logoutInactiveUser($request);
        }

        if ($user->account_status === 'Pending Approval') {
            return redirect()->route('account.pending');
        }

        if (! $user->role || ! in_array($user->role->role_name, $roles)) {
            abort(403, 'Unauthorized access.');
        }

        if (
            in_array('Administrator', $roles, true)
            && $user->role->role_name === 'Administrator'
            && ! $user->isPrimaryAdmin()
        ) {
            abort(403, 'Restricted to the primary System Administrator account.');
        }

        return $next($request);
    }

    public static function logoutInactiveUser(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => 'Your account is inactive, rejected, or suspended. Please contact Barangay Dahican Staff.',
        ]);
    }
}