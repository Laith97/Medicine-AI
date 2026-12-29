<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class MetricsCollectionMiddleware
{
    private const STATE_CACHE_KEY = 'metrics.http.state';
    private const MAX_HISTOGRAM_SAMPLES = 200;

    /**
     * Handle an incoming request and collect lightweight metrics.
     *
     * Collection is disabled by default (config monitoring.metrics.enabled) and,
     * when enabled, uses sampling plus a single cache read/write per request to
     * avoid adding database-cache load to every web/API request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('monitoring.metrics.enabled', false)) {
            return $next($request);
        }

        // Never instrument health probes
        if ($request->is('health', 'up', 'api/health')) {
            return $next($request);
        }

        // Sampling (e.g. 10% of requests by default)
        $sampleRate = (float) config('monitoring.metrics.sample_rate', 0.1);
        if ($sampleRate <= 0) {
            return $next($request);
        }
        if ($sampleRate < 1 && (mt_rand(1, 10000) / 10000) > $sampleRate) {
            return $next($request);
        }

        $startTime = microtime(true);
        $startMemory = memory_get_usage();

        $response = $next($request);

        $durationMs = (microtime(true) - $startTime) * 1000;
        $memoryUsed = memory_get_usage() - $startMemory;

        $this->collectRequestMetrics($request, $response, $durationMs, $memoryUsed);

        // Log slow requests without query strings, IPs, or user agents
        if (config('monitoring.metrics.log_slow_requests', true) && $durationMs > 2000) {
            Log::warning('Slow request detected', [
                'method' => $request->method(),
                'path' => $request->path(),
                'duration_ms' => round($durationMs, 2),
                'memory_kb' => round($memoryUsed / 1024, 2),
                'status_code' => $response->getStatusCode(),
            ]);
        }

        if ($response->getStatusCode() >= 500) {
            Log::error('Server error response', [
                'method' => $request->method(),
                'path' => $request->path(),
                'status_code' => $response->getStatusCode(),
                'duration_ms' => round($durationMs, 2),
            ]);
        }

        return $response;
    }

    /**
     * Collect request metrics in a single cache key (one read + one write).
     */
    private function collectRequestMetrics(Request $request, Response $response, float $durationMs, int $memoryUsed): void
    {
        try {
            $method = $request->method();
            $statusCode = $response->getStatusCode();
            $route = $request->route() ? ($request->route()->getName() ?? 'unnamed') : 'unknown';

            $state = Cache::get(self::STATE_CACHE_KEY, ['counters' => [], 'histograms' => []]);
            if (! is_array($state)) {
                $state = ['counters' => [], 'histograms' => []];
            }
            $state['counters'] ??= [];
            $state['histograms'] ??= [];

            // Increment counters
            $httpKey = "http_requests_total{method=\"$method\",status=\"$statusCode\"}";
            $state['counters'][$httpKey] = (int) ($state['counters'][$httpKey] ?? 0) + 1;

            if ($request->user()) {
                $state['counters']['active_users_total'] = (int) ($state['counters']['active_users_total'] ?? 0) + 1;
            }

            if (str_starts_with($request->path(), 'api/')) {
                $apiKey = "api_requests_total{route=\"$route\",method=\"$method\"}";
                $state['counters'][$apiKey] = (int) ($state['counters'][$apiKey] ?? 0) + 1;
            }

            // Bound counter cardinality (prevent unbounded growth from wildcard routes)
            if (count($state['counters']) > 500) {
                $state['counters'] = array_slice($state['counters'], -400, null, true);
            }

            // Record histograms (bounded sample window)
            $this->addHistogramSample($state['histograms'], 'http_request_duration_seconds', $durationMs / 1000);
            $this->addHistogramSample($state['histograms'], 'http_request_memory_bytes', (float) max(0, $memoryUsed));

            Cache::put(self::STATE_CACHE_KEY, $state, now()->addHours(24));
        } catch (\Throwable $e) {
            // Never let metrics collection break requests
            Log::warning('Metrics collection failed', ['error' => $e->getMessage()]);
        }
    }

    private function addHistogramSample(array &$histograms, string $metricName, float $value): void
    {
        $entry = $histograms[$metricName] ?? [
            'count' => 0,
            'sum' => 0.0,
            'min' => $value,
            'max' => $value,
            'values' => [],
        ];

        $entry['count'] = (int) ($entry['count'] ?? 0) + 1;
        $entry['sum'] = (float) ($entry['sum'] ?? 0) + $value;
        $entry['min'] = min((float) ($entry['min'] ?? $value), $value);
        $entry['max'] = max((float) ($entry['max'] ?? $value), $value);

        $values = is_array($entry['values'] ?? null) ? $entry['values'] : [];
        $values[] = $value;
        if (count($values) > self::MAX_HISTOGRAM_SAMPLES) {
            $values = array_slice($values, -self::MAX_HISTOGRAM_SAMPLES);
        }
        $entry['values'] = $values;

        $histograms[$metricName] = $entry;
    }

    /**
     * Get histogram statistics.
     */
    public static function getHistogramStats(string $metricName): array
    {
        $empty = ['count' => 0, 'sum' => 0.0, 'avg' => 0, 'p50' => 0, 'p95' => 0, 'p99' => 0];

        if (! config('monitoring.metrics.enabled', false)) {
            return $empty;
        }

        $state = Cache::get(self::STATE_CACHE_KEY, []);
        $entry = $state['histograms'][$metricName] ?? null;

        if (! is_array($entry) || empty($entry['values'])) {
            return $empty;
        }

        $values = $entry['values'];
        sort($values);
        $count = count($values);

        return [
            'count' => (int) ($entry['count'] ?? $count),
            'sum' => (float) ($entry['sum'] ?? 0),
            'avg' => $entry['sum'] / max(1, (int) ($entry['count'] ?? $count)),
            'p50' => $values[intval($count * 0.5)] ?? 0,
            'p95' => $values[intval($count * 0.95)] ?? 0,
            'p99' => $values[min($count - 1, intval($count * 0.99))] ?? 0,
        ];
    }

    /**
     * Get counter value.
     */
    public static function getCounterValue(string $metricKey): int
    {
        if (! config('monitoring.metrics.enabled', false)) {
            return 0;
        }

        $state = Cache::get(self::STATE_CACHE_KEY, []);

        return (int) ($state['counters'][$metricKey] ?? 0);
    }
}
