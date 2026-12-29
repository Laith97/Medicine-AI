<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\BinaryFileResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\StreamedResponse;

class EnsureJsonResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Never rewrite file downloads or streamed exports (e.g. CSV) as JSON errors.
        if ($response instanceof StreamedResponse
            || $response instanceof BinaryFileResponse
            || str_contains((string) $response->headers->get('Content-Disposition'), 'attachment')) {
            return $response;
        }

        // If the response is not already a JSON response, convert it
        if (!$response instanceof JsonResponse) {
            // If we get an HTML response (like a login redirect), convert it to JSON
            if (strpos($response->headers->get('Content-Type'), 'text/html') !== false) {
                return response()->json([
                    'success' => false,
                    'error' => 'Authentication required. Please log in again.',
                    'authenticated' => false,
                    'count' => 0
                ], 401);
            }

            // For other non-JSON responses, convert them to JSON
            return response()->json([
                'success' => false,
                'error' => 'Invalid response format',
                'authenticated' => false,
                'count' => 0
            ], 500);
        }

        return $response;
    }
}
