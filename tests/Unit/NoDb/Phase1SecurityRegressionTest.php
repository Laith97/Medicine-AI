<?php

namespace Tests\Unit\NoDb;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\DailyService;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Lightweight regression tests for Phase 0 & Phase 1 P0 hotfixes.
 * Runs without requiring a migrated database.
 */
class Phase1SecurityRegressionTest extends TestCase
{
    /**
     * Override DB refresh trait so NoDb tests do not run migrations.
     */
    protected function refreshTestDatabase(): void
    {
        // Intentionally no-op for NoDb unit tests.
    }

    public function test_auth_routes_are_registered_outside_local_environment(): void
    {
        $script = 'require "vendor/autoload.php"; '
            . '$app = require "bootstrap/app.php"; '
            . '$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); '
            . '$r = Illuminate\\Support\\Facades\\Route::getRoutes(); '
            . 'echo json_encode(['
            . '"env" => app()->environment(),'
            . '"login" => $r->hasNamedRoute("login"),'
            . '"logout" => $r->hasNamedRoute("logout"),'
            . '"password.request" => $r->hasNamedRoute("password.request"),'
            . '"password.reset" => $r->hasNamedRoute("password.reset"),'
            . '"register" => $r->hasNamedRoute("register"),'
            . ']);';

        $process = new Process([PHP_BINARY, '-r', $script], base_path(), ['APP_ENV' => 'production']);
        $process->run();

        $this->assertTrue($process->isSuccessful(), 'Process failed: ' . $process->getErrorOutput());
        $data = json_decode($process->getOutput(), true);
        $this->assertIsArray($data, 'Expected JSON route check output, got: ' . $process->getOutput());
        $this->assertSame('production', $data['env']);
        $this->assertTrue($data['login']);
        $this->assertTrue($data['logout']);
        $this->assertTrue($data['password.request']);
        $this->assertTrue($data['password.reset']);
        $this->assertTrue($data['register']);
    }

    public function test_reset_password_notification_sends_mail_and_does_not_broadcast(): void
    {
        $notification = new ResetPasswordNotification('sample-reset-token-123');
        $user = new User(['email' => 'patient@example.com']);

        $this->assertNotInstanceOf(ShouldBroadcast::class, $notification);
        $this->assertSame(['mail'], $notification->via($user));

        $mail = $notification->toMail($user);
        $this->assertInstanceOf(MailMessage::class, $mail);

        $arrayPayload = $notification->toArray($user);
        $this->assertArrayNotHasKey('token', $arrayPayload);
    }

    public function test_risk_calculation_engine_uses_and_semantics_for_bounded_thresholds(): void
    {
        $source = file_get_contents(app_path('Services/RiskCalculationEngine.php'));
        $this->assertStringContainsString('$meetsMin = !$hasMin || $result[\'score\'] >= $rule->threshold_min;', $source);
        $this->assertStringContainsString('$meetsMax = !$hasMax || $result[\'score\'] <= $rule->threshold_max;', $source);
        $this->assertStringContainsString('if ($meetsMin && $meetsMax)', $source);
        $this->assertGreaterThan(
            strpos($source, 'DB::commit();'),
            strpos($source, 'generateClinicalInsights('),
            'AI insights call must run after DB::commit()'
        );
    }

    public function test_daily_service_creates_private_rooms_with_timeout(): void
    {
        config(['daily.api_key' => 'test-daily-key', 'daily.domain' => 'test.daily.co']);

        Http::fake([
            'https://api.daily.co/v1/rooms' => Http::response([
                'name' => 'appt-1-abcdef123456',
                'url' => 'https://test.daily.co/appt-1-abcdef123456',
                'privacy' => 'private',
            ], 200),
        ]);

        $service = new DailyService();
        $service->createRoom('appt-1-abcdef123456', 60);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.daily.co/v1/rooms'
                && ($request['privacy'] ?? null) === 'private';
        });
    }

    public function test_hep_export_filters_by_patient_id_and_uses_local_disk(): void
    {
        $source = file_get_contents(app_path('Services/HEPDataExportService.php'));

        $this->assertStringContainsString("if (isset(\$filters['patient_id']))", $source);
        $this->assertStringContainsString("\$query->where('patient_id', \$filters['patient_id']);", $source);
        $this->assertStringContainsString("Storage::disk('local')->put(", $source);
        $this->assertStringNotContainsString('Storage::url($path)', $source);
    }

    public function test_monitoring_routes_do_not_collide_with_clinical_alerts(): void
    {
        $routes = Route::getRoutes();
        $clinicalAlerts = $routes->match(
            \Illuminate\Http\Request::create('/api/monitoring/alerts', 'GET')
        );
        $this->assertStringContainsString('ClinicalMonitoringController', $clinicalAlerts->getActionName());

        $systemAlerts = $routes->match(
            \Illuminate\Http\Request::create('/api/system-monitoring/alerts', 'GET')
        );
        $this->assertStringContainsString('MonitoringController', $systemAlerts->getActionName());

        $metricsResponse = $this->getJson('/api/metrics');
        $metricsResponse->assertStatus(403);
    }

    public function test_cors_and_csrf_hardening(): void
    {
        $allowedOrigins = config('cors.allowed_origins');
        $this->assertNotContains('*', $allowedOrigins);

        $bootstrapApp = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringNotContainsString("'stripe/*'", $bootstrapApp);
        $this->assertStringContainsString("except: ['stripe/webhook']", $bootstrapApp);

        $broadcastProvider = file_get_contents(app_path('Providers/BroadcastServiceProvider.php'));
        $this->assertStringNotContainsString('VerifyCsrfToken::except', $broadcastProvider);
    }
}
