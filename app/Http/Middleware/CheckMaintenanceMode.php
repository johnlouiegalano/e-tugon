<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\MaintenanceModeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function __construct(
        private readonly MaintenanceModeService $maintenance,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->maintenance->isEnabled()) {
            return $next($request);
        }

        if ($this->isAlwaysAllowedRequest($request)) {
            return $next($request);
        }

        $user = $request->user();

        if ($user instanceof User && $this->isSystemAdministrator($user)) {
            return $next($request);
        }

        return response()->view('errors.503', [
            'maintenance' => $this->maintenance->getState(),
        ], 503);
    }

    private function isAlwaysAllowedRequest(Request $request): bool
    {
        if ($request->routeIs('login', 'logout', 'password.*', 'admin.maintenance.toggle')) {
            return true;
        }

        if ($request->is(
            'login',
            'logout',
            'forgot-password',
            'reset-password',
            'reset-password/*',
            'confirm-password',
            'password',
            'build/*',
            'images/*',
            'manifest.webmanifest',
            'sw.js',
            'offline.html',
            'up',
        )) {
            return true;
        }

        return false;
    }

    private function isSystemAdministrator(User $user): bool
    {
        $adminEmail = trim((string) config('app.admin_email'));

        return $user->role?->role_name === 'Administrator'
            || ($adminEmail !== '' && strcasecmp((string) $user->email, $adminEmail) === 0);
    }
}
