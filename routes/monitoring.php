<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MonitoringController;

/*
|--------------------------------------------------------------------------
| Monitoring Routes
|--------------------------------------------------------------------------
|
| Routes for application monitoring, metrics collection, and health checks.
| Prometheus metrics require an authenticated admin or a configured bearer
| token (MONITORING_METRICS_TOKEN). System monitoring alerts are isolated
| under /api/system-monitoring to avoid colliding with ClinicalMonitoringController.
|
*/

Route::prefix('api')->group(function () {

    // Health check endpoint
    Route::get('/health', [MonitoringController::class, 'health']);

    // Prometheus metrics endpoint (restricted to admin or bearer token)
    Route::get('/metrics', [MonitoringController::class, 'prometheusMetrics']);

    // Detailed system monitoring endpoints (admin only)
    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('/monitoring/dashboard', [MonitoringController::class, 'dashboard']);
        Route::get('/monitoring/metrics/{type}', [MonitoringController::class, 'getMetrics']);
        Route::get('/system-monitoring/alerts', [MonitoringController::class, 'getAlerts']);
        Route::post('/system-monitoring/alerts/{id}/acknowledge', [MonitoringController::class, 'acknowledgeAlert']);
    });

});
