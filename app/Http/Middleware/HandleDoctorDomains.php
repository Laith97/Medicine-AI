<?php

namespace App\Http\Middleware;

use App\Http\Controllers\PublicLandingPageController;
use App\Models\DoctorLandingPage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class HandleDoctorDomains
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        // Skip lookups for local/IP hosts to avoid an extra DB/cache hit on every local request
        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1' || filter_var($host, FILTER_VALIDATE_IP)) {
            return $next($request);
        }

        $mainDomain = strtolower((string) config('app.domain', 'medcuraai.com'));
        $cacheTtl = (int) config('services.doctor_domains.cache_ttl', 300);
        $useCache = ! app()->environment('testing') && $cacheTtl > 0;

        // Check for custom domain
        if ($host !== $mainDomain && ! str_ends_with($host, '.' . $mainDomain)) {
            $loadCustomDomain = function () use ($host) {
                return DoctorLandingPage::with(['doctor.user', 'doctor.specialty'])
                    ->byCustomDomain($host)
                    ->published()
                    ->first();
            };

            $landingPage = $useCache
                ? Cache::remember('doctor_domain_lookup:' . sha1($host), $cacheTtl, $loadCustomDomain)
                : $loadCustomDomain();

            if ($landingPage) {
                $request->attributes->set('resolved_landing_page', $landingPage);
                $controller = new PublicLandingPageController();

                return $controller->showByDomain($request);
            }
        }

        // Check for subdomain
        if (str_ends_with($host, '.' . $mainDomain) && $host !== $mainDomain) {
            $parts = explode('.', $host);
            if (count($parts) >= 3) {
                $username = $parts[0];

                $loadSubdomain = function () use ($username) {
                    return DoctorLandingPage::with(['doctor.user', 'doctor.specialty'])
                        ->byUsername($username)
                        ->where('subdomain_enabled', true)
                        ->published()
                        ->first();
                };

                $landingPage = $useCache
                    ? Cache::remember('doctor_subdomain_lookup:' . sha1($username), $cacheTtl, $loadSubdomain)
                    : $loadSubdomain();

                if ($landingPage) {
                    $request->attributes->set('resolved_landing_page', $landingPage);
                    $controller = new PublicLandingPageController();

                    return $controller->showBySubdomain($request);
                }
            }
        }

        return $next($request);
    }
}
