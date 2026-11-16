<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized access.');
        }

        if ($user->account_status !== 'Active') {
            abort(403, 'Your account is currently inactive or suspended.');
        }

        if (! $user->role || ! in_array($user->role->role_name, $roles)) {
            abort(403, 'Unauthorized access.');
        }

        return $next($request);
    }
}