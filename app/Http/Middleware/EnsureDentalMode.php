<?php

namespace App\Http\Middleware;

use App\Support\DentalClinicContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureDentalMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Authentication required.'], 401)
                : redirect()->route('login');
        }

        $user = Auth::user();

        if ($user->isSubUser() && $user->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('dental/api/*')) {
                return response()->json(['success' => false, 'message' => 'Account deactivated.'], 403);
            }

            abort(403, 'Access denied. Your account has been deactivated.');
        }

        if ($user->isPatient() || $user->isAdmin()) {
            return $this->deny($request, 'Access denied. Dental Clinic Mode is restricted to dental clinic staff.');
        }

        $clinic = $user->resolveDentalClinic();

        // Never mutate the database on GET requests; send standalone dental doctors to explicit POST activation.
        if (! $clinic && $user->isDentalClinicUser()) {
            if ($request->expectsJson() || $request->is('dental/api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dental clinic activation required.',
                    'activate_url' => route('dental.activate.show'),
                ], 409);
            }

            return redirect()->route('dental.activate.show');
        }

        if (! $clinic || ! $clinic->isDental()) {
            return $this->deny($request, 'Access denied. This workspace is only available for Dental Mode clinics.');
        }

        $context = new DentalClinicContext($clinic);
        app()->instance(DentalClinicContext::class, $context);
        View::share('dentalClinic', $clinic);
        View::share('dentalContext', $context);

        return $next($request);
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('dental/api/*')) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        abort(403, $message);
    }
}
