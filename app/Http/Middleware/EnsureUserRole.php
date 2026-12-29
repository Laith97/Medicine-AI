<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!auth()->check()) {
            if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required.',
                    'redirect' => route('login')
                ], 401);
            }
            return redirect()->route('login');
        }

        $allowedRoles = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $token) {
                $token = trim($token);
                if ($token !== '') {
                    $allowedRoles[] = $token;
                }
            }
        }
        $allowedRoles = array_values(array_unique($allowedRoles));

        $user = auth()->user();

        // Handle sub-users - they inherit their parent's role for access purposes
        $effectiveRole = $user->role;
        if ($user->isSubUser() && $user->parentUser) {
            $effectiveRole = $user->parentUser->role;
        }

        if (!in_array($effectiveRole, $allowedRoles, true)) {
            $requiredLabel = implode(', ', $allowedRoles);
            if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Access denied. Required role: {$requiredLabel}.",
                    'error' => 'Insufficient permissions'
                ], 403);
            }
            abort(403, "Access denied. Required role: {$requiredLabel}.");
        }

        return $next($request);
    }
}
