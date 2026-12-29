<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HospitalAdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();



        // Allow super admin to access hospital admin areas directly
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Regular hospital admin checks (required even during impersonation)
        if (!$user->isHospitalAdmin()) {
            abort(403, 'Access denied. Hospital admin role required.');
        }

        if (!$user->hospital) {
            abort(403, 'Access denied. Hospital association required.');
        }
        return $next($request);
    }
}