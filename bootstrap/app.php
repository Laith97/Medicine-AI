<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use Laravel\Sanctum\SanctumServiceProvider;
use App\Jobs\CleanupExpiredKioskSessions;
use App\Jobs\CreateMonthlyInvoices;
use App\Jobs\ProcessClaimWorkflowAutomation;
use App\Jobs\ProcessInvoicePayments;
use App\Jobs\ProcessOverdueInvoices;
use App\Jobs\ProcessSubscriptionLifecycle;
use App\Jobs\ProcessWorkflowTasks;
use App\Jobs\SendInvoiceNotifications;
use App\Jobs\SyncStripeInvoices;
use App\Jobs\WaitlistCleanupJob;
use App\Jobs\WaitlistMonitoringJob;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require __DIR__.'/../routes/monitoring.php';
            require __DIR__.'/../routes/dental.php';
        },
    )
    ->withProviders([
        SanctumServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();

        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'admin.impersonation' => \App\Http\Middleware\AdminImpersonation::class,
            'doctor' => \App\Http\Middleware\EnsureUserIsDoctor::class,
            'patient' => \App\Http\Middleware\EnsureUserIsPatient::class,
            'hospital.admin' => \App\Http\Middleware\HospitalAdminMiddleware::class,
            'payment.responsible' => \App\Http\Middleware\PaymentResponsibleMiddleware::class,
            'role' => \App\Http\Middleware\EnsureUserRole::class,
            'stripe.configured' => \App\Http\Middleware\CheckStripeConfiguration::class,
            'access.restrictions' => \App\Http\Middleware\CheckAccessRestrictions::class,
            'sub.user.permissions' => \App\Http\Middleware\CheckSubUserPermissions::class,
            'eligibility.rate' => \App\Http\Middleware\EligibilityRateLimit::class,
            'eligibility.access' => \App\Http\Middleware\EligibilityAccessControl::class,
            'hep.rate' => \App\Http\Middleware\HEPRateLimit::class,
            'billing.rate' => \App\Http\Middleware\BillingRateLimit::class,
            'kiosk.auth' => \App\Http\Middleware\AuthenticateKioskDevice::class,
            'kiosk.rate-limit' => \App\Http\Middleware\KioskRateLimit::class,
            'kiosk.session-isolation' => \App\Http\Middleware\KioskSessionIsolation::class,
            'analytics.access' => \App\Http\Middleware\AnalyticsAccess::class,
            'metrics.collection' => \App\Http\Middleware\MetricsCollectionMiddleware::class,
            'dental.mode' => \App\Http\Middleware\EnsureDentalMode::class,
            'dental.locale' => \App\Http\Middleware\SetDentalLocale::class,
            'dental.permission' => \App\Http\Middleware\EnsureDentalPermission::class,
        ]);

        // Apply access restrictions to authenticated routes
        $middleware->appendToGroup('web', \App\Http\Middleware\CheckAccessRestrictions::class);

        // Apply metrics collection to all web and api routes
        $middleware->appendToGroup('web', \App\Http\Middleware\MetricsCollectionMiddleware::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\MetricsCollectionMiddleware::class);

        // Block deactivated accounts globally (web, Livewire update, profile, API).
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureAccountIsActive::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\EnsureAccountIsActive::class);

        // Keep dental staff inside the /dental workspace and off legacy APIs.
        $middleware->appendToGroup('web', \App\Http\Middleware\RedirectDentalUsersFromLegacy::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\RedirectDentalUsersFromLegacy::class);

        // Stripe webhooks verify via Stripe-Signature, not CSRF session tokens
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);

        // Handle doctor domains and subdomains
        $middleware->prependToGroup('web', \App\Http\Middleware\HandleDoctorDomains::class);
    })
    ->withSchedule(function (Schedule $schedule) {
        // Generate monthly invoices on the 1st of each month at 2 AM
        $schedule->job(new CreateMonthlyInvoices())->monthlyOn(1, '02:00')->withoutOverlapping();

        // Process overdue invoices and send reminders daily at 9 AM
        $schedule->job(new ProcessOverdueInvoices())->dailyAt('09:00')->withoutOverlapping();

        // Process invoice payments and remove restrictions every 2 hours
        $schedule->job(new ProcessInvoicePayments())->everyTwoHours()->withoutOverlapping();

        // Send invoice notifications daily at 10 AM
        $schedule->job(new SendInvoiceNotifications())->dailyAt('10:00')->withoutOverlapping();

        // Sync invoice statuses every 4 hours
        $schedule->job(new SyncStripeInvoices())->everyFourHours()->withoutOverlapping();

        // Process expired trials daily at 1 AM
        $schedule->command('trials:process-expired')->dailyAt('01:00')->withoutOverlapping();

        // Process pending claims for denial risk scoring and underpayment detection daily at 2 AM
        $schedule->command('billing:process-pending-claims')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->runInBackground();

        // Check for expiring eligibility daily at 3 AM
        $schedule->command('eligibility:check-expiring')
            ->dailyAt('03:00')
            ->withoutOverlapping()
            ->runInBackground();

        // Refresh eligibility for recurring appointments daily at 4 AM
        $schedule->command('eligibility:refresh-recurring')
            ->dailyAt('04:00')
            ->withoutOverlapping()
            ->runInBackground();

        // Process eligibility data retention monthly on the 1st at 2 AM
        $schedule->command('eligibility:retention-process --days=365')
            ->monthlyOn(1, '02:00')
            ->withoutOverlapping()
            ->runInBackground();

        // Clean up expired kiosk sessions every 15 minutes
        $schedule->job(new CleanupExpiredKioskSessions())
            ->everyFifteenMinutes()
            ->withoutOverlapping();

        // Process workflow tasks and send reminders hourly
        $schedule->job(new ProcessWorkflowTasks())
            ->hourly()
            ->withoutOverlapping();

        // Process claim workflow automation every 4 hours (grouped per hospital)
        $schedule->call(function () {
            $pendingByHospital = \App\Models\Claim::where('claim_status', 'pending')
                ->whereNotNull('hospital_id')
                ->get()
                ->groupBy('hospital_id');

            foreach ($pendingByHospital as $hospitalId => $claims) {
                ProcessClaimWorkflowAutomation::dispatch($claims, (int) $hospitalId);
            }
        })
            ->name('process-claim-workflow-automation')
            ->everyFourHours()
            ->withoutOverlapping();

        // Process subscription lifecycle daily at 8 AM
        $schedule->job(new ProcessSubscriptionLifecycle())
            ->dailyAt('08:00')
            ->withoutOverlapping();

        // Clean up expired waitlist entries daily at 3:30 AM
        $schedule->job(new WaitlistCleanupJob())
            ->dailyAt('03:30')
            ->withoutOverlapping();

        // Monitor waitlists for newly opened slots every 30 minutes
        $schedule->job(new WaitlistMonitoringJob())
            ->everyThirtyMinutes()
            ->withoutOverlapping();

        // Run system monitoring every 5 minutes
        $schedule->command('monitor:system --all')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->runInBackground();

        // Train ML models daily at 2 AM
        $schedule->command('models:train')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->evenInMaintenanceMode();

        // Retrain ML models daily at 2:30 AM
        $schedule->command('predictions:retrain')
            ->dailyAt('02:30')
            ->withoutOverlapping()
            ->runInBackground()
            ->evenInMaintenanceMode();

        // Check model health every 6 hours
        $schedule->command('models:health')
            ->everySixHours()
            ->withoutOverlapping()
            ->runInBackground();

        // Generate predictions for next 7 days daily at 3 AM
        $schedule->command('predictions:generate')
            ->dailyAt('03:00')
            ->withoutOverlapping()
            ->runInBackground()
            ->evenInMaintenanceMode();

        // Send automated 24-hour dental appointment reminders every hour
        $schedule->command('dental:send-reminders')
            ->hourly()
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
