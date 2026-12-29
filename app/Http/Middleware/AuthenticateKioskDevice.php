<?php

namespace App\Http\Middleware;

use App\Models\DoctorKioskConfig;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateKioskDevice
{
    /**
     * Authenticate kiosk API requests using either an active device token
     * (X-Kiosk-Token / kiosk_token) or a clinical user session/token.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-Kiosk-Token') ?? $request->input('kiosk_token');

        if ($token !== null && $token !== '') {
            $config = DoctorKioskConfig::where('kiosk_token', (string) $token)
                ->where('is_active', true)
                ->first();

            if (!$config) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or inactive kiosk token.',
                ], 401);
            }

            $request->attributes->set('kiosk_doctor_id', (int) $config->doctor_id);
            $request->attributes->set('kiosk_config', $config);
            $request->attributes->set('kiosk_auth_mode', 'device_token');

            return $next($request);
        }

        $user = auth('sanctum')->user() ?? auth()->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Kiosk device token or clinical authentication required.',
            ], 401);
        }

        $effectiveRole = ($user->isSubUser() && $user->parentUser)
            ? $user->parentUser->role
            : $user->role;

        if (!in_array($effectiveRole, ['admin', 'hospital_admin', 'doctor'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: patients cannot access kiosk APIs.',
            ], 403);
        }

        $request->attributes->set('kiosk_auth_mode', 'user');
        $request->attributes->set('kiosk_actor', $user);

        if ($effectiveRole === 'doctor') {
            $effectiveDoctor = $user->getEffectiveDoctor();
            if (!$effectiveDoctor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Doctor profile required.',
                ], 403);
            }
            $request->attributes->set('kiosk_doctor_id', (int) $effectiveDoctor->id);
        } elseif ($effectiveRole === 'hospital_admin') {
            if (!$user->hospital_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hospital association required.',
                ], 403);
            }
            $request->attributes->set('kiosk_hospital_id', (int) $user->hospital_id);
        } elseif ($effectiveRole === 'admin') {
            $request->attributes->set('kiosk_is_admin', true);
        }

        return $next($request);
    }
}
