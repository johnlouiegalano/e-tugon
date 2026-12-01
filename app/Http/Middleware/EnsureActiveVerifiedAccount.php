<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveVerifiedAccount
{
    /**
     * Enforce Active account status and verified email/OTP on authenticated routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized access.');
        }

        if ($user->account_status !== 'Active' && $user->account_status !== 'Pending Approval') {
            return CheckRole::logoutInactiveUser($request);
        }

        if ($user->email_verified_at === null) {
            return redirect()->route('otp.notice');
        }

        if ($user->account_status === 'Pending Approval') {
            return redirect()->route('account.pending');
        }

        return $next($request);
    }
}
