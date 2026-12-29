<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EligibilityAccessControl
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission = null): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'error' => 'Authentication required'
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Check if user has required role/permission for eligibility operations
        if (!$this->userHasEligibilityPermission($user, $permission)) {
            return response()->json([
                'error' => 'Insufficient permissions for eligibility operations'
            ], Response::HTTP_FORBIDDEN);
        }

        // Log access attempt
        \Illuminate\Support\Facades\Log::info('Eligibility access granted', [
            'user_id' => $user->id,
            'permission' => $permission,
            'route' => $request->route() ? $request->route()->getName() : 'unknown',
            'ip_address' => $request->ip(),
        ]);

        return $next($request);
    }

    /**
     * Check if user has required permission for eligibility operations
     */
    protected function userHasEligibilityPermission($user, ?string $permission): bool
    {
        $effectiveRole = ($user->isSubUser() && $user->parentUser)
            ? $user->parentUser->role
            : $user->role;

        // Define eligibility permissions aligned with application roles
        $eligibilityPermissions = [
            'eligibility.view' => ['admin', 'hospital_admin', 'doctor'],
            'eligibility.check' => ['admin', 'hospital_admin', 'doctor'],
            'eligibility.batch' => ['admin', 'hospital_admin', 'doctor'],
            'eligibility.manage' => ['admin', 'hospital_admin', 'doctor'],
        ];

        if ($permission && isset($eligibilityPermissions[$permission])) {
            $allowedRoles = $eligibilityPermissions[$permission];

            if (in_array($effectiveRole, $allowedRoles, true)) {
                return true;
            }

            // Check direct permissions (Collection or array)
            $userPermissions = $user->permissions ?? null;
            if ($userPermissions instanceof \Illuminate\Support\Collection) {
                return $userPermissions->pluck('name')->contains($permission);
            }
            if (is_array($userPermissions) && in_array($permission, $userPermissions, true)) {
                return true;
            }

            return false;
        }

        return in_array($effectiveRole, ['admin', 'hospital_admin', 'doctor'], true);
    }
}
