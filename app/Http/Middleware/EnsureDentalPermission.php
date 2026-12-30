<?php

namespace App\Http\Middleware;

use App\Support\DentalPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDentalPermission
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (! $user || ! DentalPermissions::can($user, $feature)) {
            if ($request->expectsJson() || $request->ajax() || $request->is('dental/api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied for your role.',
                ], 403);
            }

            abort(403, 'Access denied for your role.');
        }

        return $next($request);
    }
}
