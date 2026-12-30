<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectDentalUsersFromLegacy
{
    public const LEGACY_PATTERNS = [
        'dashboard',
        'doctor.*',
        'hospital-admin.*',
        'ai.*',
        'sub-users.*',
        'diagnosis.*',
        'prescriptions.*',
        'clinical.*',
        'appointments.*',
        'reviews.*',
        'notifications.*',
        'settings',
        'settings.update',
        'api.doctor.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof \App\Models\User || ! $user->isDentalClinicUser()) {
            return $next($request);
        }

        if (! $request->routeIs(...self::LEGACY_PATTERNS)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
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
}
