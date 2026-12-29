<?php

namespace Tests\Unit\NoDb;

use App\Models\DoctorLandingPage;
use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class Phase6FrontendAssetsTest extends TestCase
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

    public function test_toolchain_uses_single_tailwind_v3_pipeline_with_js_content(): void
    {
        $package = json_decode($this->read('package.json'), true, 512, JSON_THROW_ON_ERROR);
        $allDeps = ($package['dependencies'] ?? []) + ($package['devDependencies'] ?? []);

        $this->assertArrayNotHasKey('@tailwindcss/vite', $allDeps, 'Conflicting Tailwind v4 Vite plugin must not be installed');
        $this->assertStringStartsWith('^3.', $allDeps['tailwindcss']);
        $this->assertArrayHasKey('@types/d3', $package['devDependencies']);
        $this->assertArrayNotHasKey('@types/d3', $package['dependencies']);

        $tailwind = $this->read('tailwind.config.js');
        $this->assertStringContainsString('./resources/js/**/*.{js,jsx,ts,tsx}', $tailwind);

        $postcss = $this->read('postcss.config.js');
        $this->assertStringContainsString('tailwindcss', $postcss);
        $this->assertStringContainsString('autoprefixer', $postcss);

        $vite = $this->read('vite.config.ts');
        foreach ([
            'resources/css/app.css',
            'resources/css/dashboard-enhancements.css',
            'resources/css/ui-consistency.css',
            'resources/js/app.js',
            'resources/js/dashboard-enhancements.js',
            'resources/js/analytics-dashboard/main.tsx',
            'resources/js/voice-assistant-main.jsx',
        ] as $entry) {
            $this->assertStringContainsString($entry, $vite, "Missing Vite input entry: {$entry}");
        }

        $appCss = $this->read('resources/css/app.css');
        $this->assertLessThan(
            strpos($appCss, '@tailwind base'),
            strpos($appCss, "@import 'dashboard-enhancements.css'"),
            'CSS @import must appear before @tailwind directives'
        );
    }

    public function test_vite_entrypoints_and_layouts_are_clean(): void
    {
        $analytics = $this->read('resources/views/analytics/dashboard.blade.php');
        $this->assertStringNotContainsString('mix(', $analytics);
        $this->assertStringContainsString("@vite(['resources/js/analytics-dashboard/main.tsx'])", $analytics);

        foreach (['resources/views/layouts/admin.blade.php', 'resources/views/welcome.blade.php'] as $layout) {
            $this->assertStringContainsString('@viteReactRefresh', $this->read($layout), "Missing @viteReactRefresh in {$layout}");
        }

        // Guest auth layout uses static CSS only and does not load Vite/React.
        $this->assertStringNotContainsString('@vite(', $this->read('resources/views/layouts/guest.blade.php'));

        $welcome = $this->read('resources/views/welcome.blade.php');
        $this->assertStringNotContainsString('tailwindcss v4', $welcome);
        $this->assertStringNotContainsString('</style>' . "\n" . '        @endif', $welcome);

        $this->assertFileExists($this->root . '/public/css/ui-consistency.css');

        $appJs = $this->read('resources/js/app.js');
        $this->assertStringContainsString("import('./components/ClinicalMonitoringApp')", $appJs);
        $this->assertStringContainsString('clinical-dashboard-root', $appJs);
    }

    public function test_blade_views_have_no_missing_route_calls_or_unsafe_asset_calls(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root . '/resources/views')
        );

        $assertedViews = 0;
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $assertedViews++;
            $contents = (string) file_get_contents($file->getPathname());
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($this->root) + 1));

            $this->assertStringNotContainsString('mix(', $contents, "Legacy mix() call found in {$relative}");
            $this->assertDoesNotMatchRegularExpression('/@vite\s*\(\s*\[\s*[\'"]public\//', $contents, "Public path passed to @vite in {$relative}");
        }
        $this->assertGreaterThan(100, $assertedViews);

        $doctorDash = $this->read('resources/views/doctor/dashboard.blade.php');
        $this->assertStringNotContainsString("route('ai.ambient-listening')", $doctorDash);
        $this->assertStringNotContainsString("route('doctor.cases-overview')", $doctorDash);
        $this->assertStringContainsString("route('ai.ambient-listening.index')", $doctorDash);
        $this->assertStringContainsString("route('doctor.cases.overview')", $doctorDash);

        $prefs = $this->read('resources/views/notifications/preferences.blade.php');
        $this->assertStringContainsString("route('notifications.preferences.update')", $prefs);

        $status = $this->read('resources/views/patient/appointment-status.blade.php');
        $this->assertStringNotContainsString('appointments.reschedule.form', $status);
        $this->assertStringContainsString('route(\'appointments.show\', $appointment)', $status);
        $this->assertStringContainsString("asset('css/realtime-appointments.css')", $status);

        $queue = $this->read('resources/views/components/realtime-appointment-queue.blade.php');
        $this->assertStringNotContainsString('api.appointments', $queue);
        $this->assertStringContainsString("route(\"appointments.index\")", $queue);
        $this->assertStringContainsString("route(\"doctor.appointments.status\"", $queue);

        $card = $this->read('resources/views/components/appointment-card.blade.php');
        $this->assertStringNotContainsString('doctor.appointments.edit', $card);

        $pageBuilder = $this->read('resources/views/doctor/landing-page/page-builder.blade.php');
        $this->assertStringContainsString("view()->exists('doctor.landing-page.sections.' . \$sectionType)", $pageBuilder);

        // Disabled/orphaned admin views must use SafeRoute fallback instead of crashing
        foreach ([
            'resources/views/alerts/index.blade.php' => 'SafeRoute::to(\'alerts.show\'',
            'resources/views/admin/system-settings.blade.php' => 'SafeRoute::to(\'admin.system-settings.update\'',
            'resources/views/admin/waitlist/dashboard.blade.php' => 'SafeRoute::to(\'admin.waitlist.analytics\'',
            'resources/views/admin/invoices/index.blade.php' => 'SafeRoute::to(\'admin.invoices.index\'',
            'resources/views/admin/payers/index.blade.php' => 'SafeRoute::to(\'admin.payers.index\'',
        ] as $view => $expected) {
            $this->assertStringContainsString($expected, $this->read($view), "Expected SafeRoute fallback in {$view}");
        }

        $this->assertTrue(class_exists(\App\Support\SafeRoute::class));
    }

    public function test_csrf_handling_in_notification_dropdown_and_rules_view(): void
    {
        $dropdown = $this->read('resources/views/components/notification-dropdown.blade.php');
        $this->assertStringNotContainsString('_token=', $dropdown);
        $this->assertStringContainsString("'X-CSRF-TOKEN': csrfToken", $dropdown);

        $rules = $this->read('resources/views/admin/payers/rules/index.blade.php');
        $this->assertStringContainsString("'X-CSRF-TOKEN':", $rules);
        $this->assertStringContainsString('SafeRoute::to', $rules);
    }

    public function test_master_layout_removes_env_debug_scripts_and_duplicates(): void
    {
        $master = $this->read('resources/views/master.blade.php');

        $this->assertStringNotContainsString('env(', $master);
        $this->assertStringNotContainsString('notification-accessibility-test.js', $master);
        $this->assertStringNotContainsString('pusher-connection-test.js', $master);
        $this->assertStringNotContainsString('notification-debug.js', $master);
        $this->assertStringNotContainsString('websocket-test.js', $master);
        $this->assertStringNotContainsString('?v={{ time() }}', $master);
        $this->assertSame(1, substr_count($master, 'sounds/notification-sound.js'), 'Notification sound script should load once');
        $this->assertSame(1, substr_count($master, 'name="notification-sound-enabled"'), 'Notification meta tag should appear once');
    }

    public function test_xss_protections_in_blade_and_js(): void
    {
        $blogPost = $this->read('resources/views/doctor/landing-page/blog-post.blade.php');
        $this->assertStringContainsString('HtmlSanitizer::clean($blogPost->content)', $blogPost);
        $this->assertStringNotContainsString('{!! $blogPost->content !!}', $blogPost);

        $doctorBlogShow = $this->read('resources/views/doctor/blog/show.blade.php');
        $this->assertStringContainsString('HtmlSanitizer::clean($post->content)', $doctorBlogShow);

        $voiceShow = $this->read('resources/views/voice-assistant/show.blade.php');
        $this->assertSame(2, substr_count($voiceShow, "html_input' => 'strip'"));
        $this->assertSame(2, substr_count($voiceShow, "allow_unsafe_links' => false"));

        $landingLayout = $this->read('resources/views/layouts/landing-page.blade.php');
        $this->assertStringContainsString('custom_css_stylesheet', $landingLayout);
        $this->assertStringContainsString('JSON_HEX_TAG', $landingLayout);
        $this->assertStringNotContainsString('{!! $landingPage->custom_css !!}', $landingLayout);

        foreach ([
            'resources/views/dashboard.blade.php',
            'resources/views/doctor/analytics/index.blade.php',
            'resources/views/hospital-admin/analytics/financial.blade.php',
            'resources/views/hospital-admin/analytics/overview.blade.php',
        ] as $view) {
            $this->assertStringNotContainsString('{!! json_encode(', $this->read($view), "Raw json_encode found in {$view}");
        }

        $unified = $this->read('resources/js/unified-notifications.js');
        $this->assertStringNotContainsString('toast.innerHTML', $unified);
        $this->assertStringContainsString('titleEl.textContent = String(title', $unified);
        $this->assertStringContainsString('messageEl.textContent = String(message', $unified);
        $this->assertStringContainsString('if (!this.channel)', $unified);
        $this->assertStringContainsString('this.ownsPusher', $unified);
        $this->assertSame(1, substr_count($unified, "'system-alert': {"));
        $this->assertStringNotContainsString('57bd15962a354114cb5e', $unified);
        $this->assertStringNotContainsString('57bd15962a354114cb5e', $this->read('resources/js/bootstrap.js'));

        $publicNotif = $this->read('public/js/notifications.js');
        $this->assertStringNotContainsString('.catch(e => );', $publicNotif);
        $this->assertStringContainsString('escapeHtml(notification.title)', $publicNotif);

        $publicOpenAi = $this->read('public/js/openai.js');
        $this->assertStringContainsString('escapeHtml(file.name)', $publicOpenAi);
        $this->assertStringContainsString('errorText.textContent = content;', $publicOpenAi);

        $publicPageBuilder = $this->read('public/js/page-builder.js');
        $this->assertStringContainsString('escapeHtml(value)', $publicPageBuilder);
    }

    public function test_html_sanitizer_and_landing_custom_css_are_safe(): void
    {
        $dirty = '<p>Hello <strong>world</strong><script>alert(1)</script>'
            . '<a href="javascript:alert(1)" onclick="evil()">bad</a>'
            . '<a href="https://example.com" target="_blank">good</a>'
            . '<img src="javascript:alert(1)" onerror="alert(1)">'
            . '<img src="/images/logo.png" alt="Logo"></p>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<p>Hello <strong>world</strong>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('src="/images/logo.png"', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);

        $model = new DoctorLandingPage([
            'custom_css' => [
                'body { color: #111; }',
                '</style><script>alert(1)</script><style>@import url("evil.css"); width: expression(alert(1));',
            ],
        ]);

        $css = $model->custom_css_stylesheet;

        $this->assertIsString($css);
        $this->assertStringContainsString('body { color: #111; }', $css);
        $this->assertStringNotContainsString('</style', $css);
        $this->assertStringNotContainsString('<script', $css);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('expression(', $css);

        $emptyModel = new DoctorLandingPage(['custom_css' => []]);
        $this->assertSame('', $emptyModel->custom_css_stylesheet);
    }

    public function test_recorders_and_service_worker_have_no_leaks_or_phi_logs(): void
    {
        $ambient = $this->read('resources/js/components/AmbientAudioRecorder.jsx');
        $this->assertStringContainsString('recorder.destroy()', $ambient);
        $this->assertStringContainsString('recorderRef.current = null;', $ambient);
        $this->assertStringNotContainsString('Server transcript received:', $ambient);
        $this->assertStringNotContainsString('Server response data:', $ambient);

        $recorder = $this->read('resources/js/utils/MedicalAmbientRecorder.js');
        $this->assertStringContainsString('this.cleanup()', $recorder);
        $this->assertStringContainsString('clearTimeout(this.reconnectTimer)', $recorder);
        $this->assertStringNotContainsString('token=${encodedToken}', $recorder);
        $this->assertStringNotContainsString('FINAL', $recorder);

        $sw = $this->read('public/sw.js');
        $this->assertStringNotContainsString('document.querySelector', $sw);
        $this->assertStringNotContainsString('/js/sounds/notification-sound.js', $sw);
        $this->assertStringNotContainsString('notification-debug.js', $sw);
        $this->assertStringContainsString("/sounds/notification-sound.js", $sw);
        $this->assertStringContainsString('try {', $sw);

        $plugins = $this->read('public/js/plugins.min.js');
        $this->assertSame(1, substr_count($plugins, 'function isTouchSupported(){'));
        $this->assertStringContainsString('function isTouchSupportedMb(){', $plugins);
    }

    public function test_analytics_dashboard_fixes_are_in_place(): void
    {
        $dashboard = $this->read('resources/js/analytics-dashboard/components/Dashboard/Dashboard.tsx');
        $this->assertStringContainsString('useCallback', $dashboard);
        $this->assertStringContainsString('activeSelectedWidget', $dashboard);

        $dataHook = $this->read('resources/js/analytics-dashboard/hooks/useDashboardData.ts');
        $this->assertStringContainsString('/api/analytics/dashboard/executive', $dataHook);
        $this->assertStringContainsString('[dashboardId, refreshKey]', $dataHook);
        $this->assertStringNotContainsString('Bearer ${localStorage.getItem(\'auth_token\')}', $dataHook);

        $realtimeHook = $this->read('resources/js/analytics-dashboard/hooks/useRealTimeUpdates.ts');
        $this->assertStringNotContainsString('socket.io-client', $realtimeHook);
        $this->assertStringContainsString('Echo', $realtimeHook);
        $this->assertStringContainsString('onUpdateRef', $realtimeHook);

        $d3 = $this->read('resources/js/analytics-dashboard/components/Widgets/D3ChartWidget.tsx');
        $this->assertStringContainsString("chartType === 'bar' || chartType === 'd3-bar'", $d3);
        $this->assertStringContainsString("chartType === 'line' || chartType === 'd3-line'", $d3);

        $table = $this->read('resources/js/analytics-dashboard/components/Widgets/TableWidget.tsx');
        $this->assertStringNotContainsString('Data 1', $table);
    }

    public function test_cleanup_removed_demo_bloat_and_debug_artifacts(): void
    {
        $this->assertDirectoryDoesNotExist($this->root . '/public/demos/car');
        $this->assertDirectoryDoesNotExist($this->root . '/public/demos/furniture');
        $this->assertDirectoryDoesNotExist($this->root . '/public/demos/music');
        $this->assertDirectoryExists($this->root . '/public/demos/medical');

        foreach ([
            'public/js/openai-backup.js',
            'public/js/voice-assistant-cleaned.js',
            'public/js/notification-debug.js',
            'public/js/notification-diagnostics.js',
            'public/js/pusher-connection-test.js',
            'public/js/websocket-test.js',
            'public/js/connection-test.js',
            'public/css/components/ion.rangeslider.css.map',
            'resources/views/debug-assets.blade.php',
            'resources/views/notification-diagnostics.blade.php',
            'resources/views/websocket-test.blade.php',
            'resources/views/openai_backup.blade.php',
            'resources/views/temp_script_replacement.blade.php',
            'resources/views/doctor/hep/show_fixed.blade.php',
        ] as $removedFile) {
            $this->assertFileDoesNotExist($this->root . '/' . $removedFile, "Leftover debug/backup file still exists: {$removedFile}");
        }
    }

    public function test_all_public_javascript_files_pass_node_syntax_check(): void
    {
        $node = (new ExecutableFinder())->find('node');
        if (! $node) {
            $this->markTestSkipped('Node.js is not available in PATH');
        }

        $files = glob($this->root . '/public/js/*.js');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $process = new Process([$node, '--check', $file]);
            $process->run();
            $this->assertSame(
                0,
                $process->getExitCode(),
                'JavaScript syntax error in ' . basename($file) . ': ' . $process->getErrorOutput()
            );
        }
    }
}
