<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectDentalUsersFromLegacy
{
    /**
     * Routes dental clinic users may still reach.
     *
     * Everything else (legacy workspaces, legacy APIs, profile links, medical AI,
     * video rooms, etc.) is denied by default.
     */
    public const ALLOWED_ROUTE_PATTERNS = [
        'dental.*',
        'livewire.*',
        'default.livewire.update',
        'storage.*',
        'login',
        'logout',
        'password.*',
        'password.confirm',
        'password.update',
        'verification.*',
        'profile.*',
        'register',
        'register.doctor',
        'patient.register',
        'patient.register.store',
        'sanctum.csrf-cookie',
        'broadcasting.auth',
        'api.auth.check-redirect',
    ];

    /**
     * Path fallbacks for routes that are unnamed or only need auth infrastructure.
     */
    public const ALLOWED_PATHS = [
        'dental',
        'dental/*',
        'livewire/*',
        'storage/*',
        'login',
        'logout',
        'register',
        'register/*',
        'forgot-password',
        'reset-password',
        'reset-password/*',
        'verify-email',
        'verify-email/*',
        'confirm-password',
        'password',
        'profile',
        'profile/*',
        'sanctum/csrf-cookie',
        'broadcasting/auth',
        'api/auth/check-redirect',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // For bearer-token API requests the auth middleware has not run yet.
        if (! $user instanceof User && $request->is('api/*') && $request->bearerToken()) {
            $user = Auth::guard('sanctum')->user();
        }

        if (! $user instanceof User || ! $user->isDentalClinicUser()) {
            return $next($request);
        }

        if ($this->isAllowed($request)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => 'Dental staff use the Dental Clinic Mode workspace.',
                'redirect' => route('dental.today'),
            ], 403);
        }

        $target = match (true) {
            $request->routeIs('notifications.*') => 'dental.notifications.index',
            $request->routeIs('settings', 'settings.update') => 'dental.profile.edit',
            default => 'dental.today',
        };

        return redirect()->route($target);
    }

    private function isAllowed(Request $request): bool
    {
        if ($request->routeIs(...self::ALLOWED_ROUTE_PATTERNS)) {
            return true;
        }

        return $request->is(...self::ALLOWED_PATHS);
    }
}
