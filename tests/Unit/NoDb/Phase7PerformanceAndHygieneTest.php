<?php

namespace Tests\Unit\NoDb;

use PHPUnit\Framework\TestCase;

class Phase7PerformanceAndHygieneTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = dirname(__DIR__, 3);
    }

    private function read(string $relativePath): string
    {
        $path = $this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $this->assertFileExists($path, "Expected file to exist: {$relativePath}");

        return (string) file_get_contents($path);
    }

    public function test_metrics_middleware_is_lightweight_and_disabled_by_default(): void
    {
        $config = $this->read('config/monitoring.php');
        $this->assertMatchesRegularExpression("/'enabled'\\s*=>\\s*env\\('METRICS_ENABLED',\\s*false\\)/", $config);
        $this->assertStringContainsString("'sample_rate'", $config);

        $middleware = $this->read('app/Http/Middleware/MetricsCollectionMiddleware.php');
        $this->assertStringContainsString("if (! config('monitoring.metrics.enabled', false))", $middleware);
        $this->assertStringContainsString('sample_rate', $middleware);
        $this->assertStringContainsString('STATE_CACHE_KEY', $middleware);
        $this->assertStringNotContainsString("Cache::increment('metrics_request_count')", $middleware);
        $this->assertStringNotContainsString('->fullUrl()', $middleware);
        $this->assertStringContainsString("'path' => \$request->path()", $middleware);

        $envExample = $this->read('.env.example');
        $this->assertStringContainsString('METRICS_ENABLED=false', $envExample);
        $this->assertStringContainsString('METRICS_SAMPLE_RATE=0.1', $envExample);
    }

    public function test_doctor_domain_middleware_caches_and_skips_local_hosts(): void
    {
        $middleware = $this->read('app/Http/Middleware/HandleDoctorDomains.php');
        $this->assertStringContainsString("'localhost'", $middleware);
        $this->assertStringContainsString("'127.0.0.1'", $middleware);
        $this->assertStringContainsString('FILTER_VALIDATE_IP', $middleware);
        $this->assertStringContainsString('Cache::remember(', $middleware);
        $this->assertStringContainsString('resolved_landing_page', $middleware);

        $controller = $this->read('app/Http/Controllers/PublicLandingPageController.php');
        $this->assertStringContainsString("resolved_landing_page", $controller);
    }

    public function test_query_hotspots_are_bounded_and_chunked(): void
    {
        $predictive = $this->read('app/Services/PredictiveAnalyticsService.php');
        $this->assertStringContainsString('->limit(5000)', $predictive);
        $this->assertStringContainsString('criticalPatientIds', $predictive);
        $this->assertStringNotContainsString('$appts = Appointment::whereNotNull(\'patient_id\')->where(\'appointment_date\',\'<\',now())->get();', $predictive);

        $featureExtractor = $this->read('app/Services/FeatureExtractor.php');
        $this->assertStringContainsString('getPatientAppointments', $featureExtractor);
        $this->assertStringContainsString('patientDiagnosesCache', $featureExtractor);

        $waitlist = $this->read('app/Services/WaitlistService.php');
        $this->assertStringContainsString('$bookedByDate = Appointment::where(\'doctor_id\', $doctorId)', $waitlist);
        $this->assertStringContainsString('->selectRaw(\'priority_level, COUNT(*) as total\')', $waitlist);
        $this->assertStringContainsString("pluck('created_at');", $waitlist);
        $this->assertStringContainsString("Waitlist::with('patient')", $waitlist);

        $etl = $this->read('app/Services/DataWarehouse/ETLService.php');
        $this->assertStringContainsString('chunkById(self::CHUNK_SIZE', $etl);
        $this->assertStringContainsString('->upsert($chunk', $etl);
        $this->assertStringNotContainsString('Doctor::all()', $etl);
        $this->assertStringNotContainsString('StripeInvoice::all()', $etl);

        $monthly = $this->read('app/Services/MonthlyInvoiceService.php');
        $this->assertStringContainsString('->chunkById(200,', $monthly);
        $this->assertStringNotContainsString("with(['monthlyInvoiceSetting', 'stripeInvoices'])->get()", $monthly);

        $openai = $this->read('app/Http/Controllers/OpenAIController.php');
        $this->assertStringContainsString('->limit(500)', $openai);
        $this->assertStringContainsString('->limit(300)', $openai);
        $this->assertStringContainsString('->limit(200)', $openai);
        $this->assertStringNotContainsString("Log::info('Final medical info: '", $openai);
        $this->assertStringNotContainsString("Log::info('generatePatientSummary called with request data:'", $openai);

        $chat = $this->read('app/Http/Controllers/PublicChatController.php');
        $this->assertStringContainsString('$welcomeMessage ?? $this->chatService->generateWelcomeMessage($doctor)', $chat);
        $this->assertStringContainsString('->limit(500)', $chat);
    }

    public function test_vulnerable_dependencies_were_upgraded(): void
    {
        $composer = json_decode($this->read('composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('^7.0', $composer['require']['firebase/php-jwt'] ?? '');
        $this->assertStringContainsString('0.22', $composer['require']['openai-php/laravel'] ?? '');

        $package = json_decode($this->read('package.json'), true, 512, JSON_THROW_ON_ERROR);
        $deps = ($package['dependencies'] ?? []) + ($package['devDependencies'] ?? []);
        $this->assertArrayNotHasKey('socket.io-client', $deps);
        $this->assertArrayNotHasKey('@tailwindcss/vite', $deps);
    }

    public function test_dangerous_commands_and_hardcoded_emails_are_removed(): void
    {
        $this->assertFileDoesNotExist($this->root . '/app/Console/Kernel.php');

        foreach ([
            'CreateSubUserManual.php',
            'DebugSubUser.php',
            'VerifyPredictions.php',
            'VerifyDataSharing.php',
            'SendTestEmail.php',
            'CreateTestAppointment.php',
            'CreateTestPrices.php',
            'CreateTestSubUser.php',
            'CleanTestAppointments.php',
            'CreateHospitalAdminDemo.php',
            'SetupStripeDemo.php',
            'FinalSubUserTest.php',
            'TestEmailConfiguration.php',
            'TestHospitalAdminLogin.php',
            'TestStripeIntegration.php',
        ] as $deletedCommand) {
            $this->assertFileDoesNotExist(
                $this->root . '/app/Console/Commands/' . $deletedCommand,
                "Dangerous/test command still exists: {$deletedCommand}"
            );
        }

        $verify = $this->read('app/Console/Commands/VerifyUserEmail.php');
        $this->assertStringNotContainsString('{--all', $verify);
        $this->assertStringContainsString('confirm(', $verify);

        $grant = $this->read('app/Console/Commands/GrantPermissionsToSubUser.php');
        $this->assertStringNotContainsString('{--all', $grant);
        $this->assertStringContainsString('confirm(', $grant);

        $routesConsole = $this->read('routes/console.php');
        $this->assertStringNotContainsString("Artisan::command('invoices:generate-monthly'", $routesConsole);

        foreach ([
            'app/Console/Commands/EmailHealthCheckCommand.php',
            'app/Console/Commands/EmailMonitorCommand.php',
            'app/Http/Controllers/ContactController.php',
        ] as $file) {
            $this->assertStringNotContainsString('laythfares99@gmail.com', $this->read($file), "Hardcoded personal email in {$file}");
            $this->assertStringNotContainsString('malikqattom@gmail.com', $this->read($file), "Hardcoded personal email in {$file}");
        }

        $mailConfig = $this->read('config/mail.php');
        $this->assertStringContainsString("'contact_recipients'", $mailConfig);
        $this->assertStringContainsString('CONTACT_FORM_RECIPIENTS', $mailConfig);

        $appConfig = $this->read('config/app.php');
        $this->assertStringContainsString("'domain' => env('APP_DOMAIN'", $appConfig);
    }

    public function test_repository_hygiene_cleanup_and_deploy_script_safety(): void
    {
        $this->assertDirectoryDoesNotExist($this->root . '/.playwright-mcp');

        foreach ([
            'check_appointment.php',
            'fix-medical-summary.js',
            'fix-patient-medical-summary.php',
            'cases_page.html',
            'landing-page-test.html',
            'test-modal.html',
            'performance-validation.php',
            'simple_validation.php',
            'test_multi_device_sync.php',
            'test_openai.php',
            'test-patient-data.php',
            'trial_transition_validation.php',
            'verify-page-builder-working.php',
            'deploy-voice-fix.sh',
            'fix-toast.sh',
            'install-supervisor.sh',
            'install-twilio.sh',
            'start_queue_worker.sh',
            'fix-assemblyai-websocket.md',
            'login-page.png',
            'VOICE_ASSISTANT_IMPROVEMENTS.php',
            'routes/debug-auth.php',
            'routes/test-broadcasting-auth.php',
            '.github/workflows/pull-requests.yml',
            '.github/workflows/issues.yml',
            '.github/workflows/update-changelog.yml',
        ] as $removedFile) {
            $this->assertFileDoesNotExist($this->root . '/' . $removedFile, "Stray/unsafe file still exists: {$removedFile}");
        }

        $deploy = $this->read('scripts/deploy-clearinghouse.sh');
        $this->assertStringContainsString('set -euo pipefail', $deploy);
        $this->assertStringContainsString('MYSQL_PWD=', $deploy);
        $this->assertStringNotContainsString('-p$DB_PASS', $deploy);
        $this->assertStringNotContainsString('artisan serve --host=0.0.0.0', $deploy);
        $this->assertStringNotContainsString('php8.1-fpm', $deploy);
        $this->assertStringNotContainsString('opcache:clear', $deploy);
        $this->assertStringContainsString("<<'EOF'", $deploy);

        $realtimeDeploy = $this->read('scripts/deploy-realtime-features.sh');
        $this->assertStringContainsString('MYSQL_PWD="$DB_PASSWORD" mysqldump', $realtimeDeploy);
        $this->assertStringNotContainsString('-p"$DB_PASSWORD"', $realtimeDeploy);
        $this->assertStringNotContainsString('php8.1-fpm', $realtimeDeploy);

        $waitlistDeploy = $this->read('scripts/deploy-waitlist-monitoring.sh');
        $this->assertStringContainsString('MYSQL_PWD="${DB_PASSWORD:-}"', $waitlistDeploy);
        $this->assertStringNotContainsString('-p"${DB_PASSWORD:-}"', $waitlistDeploy);

        $nginx = $this->read('config/nginx/medicine-ai.conf');
        $this->assertStringContainsString('client_max_body_size 30M;', $nginx);
        $this->assertStringContainsString('limit_req_zone $binary_remote_addr zone=api:10m', $nginx);
        $this->assertStringContainsString('upload_max_filesize=30M', $nginx);
        $this->assertStringNotContainsString('Access-Control-Allow-Credentials', $nginx);
        $this->assertStringNotContainsString('https://your-domain.com" always', $nginx);
    }

    public function test_metrics_service_has_no_fabricated_random_values(): void
    {
        $metricsService = $this->read('app/Services/Monitoring/MetricsService.php');
        $this->assertDoesNotMatchRegularExpression('/\brand\s*\(/', $metricsService);
        $this->assertStringContainsString('/proc/uptime', $metricsService);
    }
}
