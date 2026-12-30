<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Block deactivated accounts on every authenticated surface (web, Livewire, API).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User && $request->is('api/*') && $request->bearerToken()) {
            $user = Auth::guard('sanctum')->user();
        }

        if (! $user instanceof User) {
            return $next($request);
        }

        // Admin impersonation has its own validation lifecycle.
        if ($request->hasSession()
            && $request->session()->has('impersonating_admin_id')
            && $request->session()->has('impersonating_user_id')) {
            return $next($request);
        }

        if ($user->is_active === false) {
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
            }

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->ajax() || $request->is('api/*') || $request->is('livewire/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Your account has been deactivated.',
                ], 403);
            }

            abort(403, 'Access denied. Your account has been deactivated.');
        }

        return $next($request);
    }
}
