<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Redirect authenticated users flagged with must_change_password to Account Profile.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            if ($request->routeIs('profile.edit', 'password.update', 'logout')) {
                return $next($request);
            }

            return redirect()
                ->route('profile.edit')
                ->with('warning', 'For your security, please change your temporary password before accessing your barangay portal.');
        }

        return $next($request);
    }
}
