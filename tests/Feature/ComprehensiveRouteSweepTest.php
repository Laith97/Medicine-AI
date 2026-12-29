<?php

use App\Models\Doctor;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

uses(RefreshDatabase::class);

/**
 * Every static GET route must respond without an unexpected server error
 * for each user role. Parameterised routes are covered by feature tests and
 * the browser E2E suite.
 */
function sweepableRoutes(): array
{
    $unsafe = '/^(test|debug|api\/|storage|up$|pusher-auth|register|reset-password|verify-email|sanctum|livewire)/i';

    $routes = [];
    foreach (Route::getRoutes() as $route) {
        $uri = '/'.ltrim($route->uri(), '/');
        if (! in_array('GET', $route->methods(), true) || str_contains($uri, '{')) {
            continue;
        }
        if (preg_match($unsafe, $uri) || str_contains($uri, '/test-') || str_contains($uri, '/debug')) {
            continue;
        }
        $routes[] = $uri;
    }

    return array_values(array_unique($routes));
}

function sweepUser(string $role): User
{
    $user = User::factory()->create([
        'role' => $role,
        'email_verified_at' => now(),
        'subscription_active' => true,
    ]);

    if ($role === 'doctor') {
        $specialty = Specialty::first() ?? Specialty::factory()->create();
        Doctor::firstOrCreate(
            ['user_id' => $user->id],
            [
                'specialty_id' => $specialty->id,
                'license_number' => 'E2E-'.$user->id,
                'is_verified' => true,
                'is_active' => true,
            ]
        );
    }

    return $user;
}

function sweepExpectedStatus(Throwable $e): ?int
{
    if ($e instanceof AuthenticationException) {
        return 401;
    }
    if ($e instanceof AuthorizationException || $e instanceof ValidationException) {
        return $e instanceof ValidationException ? 422 : 403;
    }
    if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
        return $e->getStatusCode();
    }

    return null;
}

foreach (['guest', 'doctor', 'patient', 'admin', 'hospital_admin'] as $role) {
    test("static GET routes render without 5xx for {$role}", function () use ($role) {
        // Keep the sweep deterministic and offline: external APIs are out of scope.
        Http::fake(fn () => Http::response(['error' => 'external API disabled during sweep'], 503));
        // Fail fast on exceptions instead of rendering Ignition's 500 page for every route.
        $this->withoutExceptionHandling();

        if ($role !== 'guest') {
            $this->actingAs(sweepUser($role));
        }

        $errors = [];
        foreach (sweepableRoutes() as $uri) {
            try {
                $response = $this->get($uri);
                $status = $response->getStatusCode();
                if ($status >= 500) {
                    $errors[] = sprintf('[%s] %d %s', $role, $status, $uri);
                }
            } catch (Throwable $e) {
                if (sweepExpectedStatus($e) !== null) {
                    continue; // Expected 401/403/404/422 enforcement.
                }
                $errors[] = sprintf(
                    '[%s] %s :: %s (%s:%d)',
                    $role,
                    $uri,
                    $e->getMessage(),
                    basename($e->getFile()),
                    $e->getLine()
                );
            }
        }

        expect($errors)->toBe([], implode("\n", $errors));
    });
}

test('admin guard static GET routes render without 5xx', function () {
    Http::fake(fn () => Http::response(['error' => 'external API disabled during sweep'], 503));
    $this->withoutExceptionHandling();

    $admin = \App\Models\Admin::factory()->create();
    $this->actingAs($admin, 'admin');

    $errors = [];
    $ok = 0;
    foreach (sweepableRoutes() as $uri) {
        if (! str_starts_with($uri, '/admin')) {
            continue;
        }
        try {
            $status = $this->get($uri)->getStatusCode();
            if ($status >= 500) {
                $errors[] = sprintf('[admin-guard] %d %s', $status, $uri);
            } elseif ($status === 200) {
                $ok++;
            }
        } catch (Throwable $e) {
            if (sweepExpectedStatus($e) !== null) {
                continue;
            }
            $errors[] = sprintf('[admin-guard] %s :: %s (%s:%d)', $uri, $e->getMessage(), basename($e->getFile()), $e->getLine());
        }
    }

    expect($errors)->toBe([], implode("\n", $errors));
    expect($ok)->toBeGreaterThan(0, 'Admin guard routes must actually be exercised, not just redirected.');
});

test('waitlist queue health metrics do not recurse and health endpoint returns 200', function () {
    Http::fake(fn () => Http::response(['error' => 'external API disabled during sweep'], 503));

    $start = microtime(true);
    $metrics = app(\App\Services\WaitlistQueueMonitoringService::class)->getQueueHealthMetrics();
    $elapsed = microtime(true) - $start;

    expect($metrics['performance_indicators']['system_health_score'])->toBeGreaterThanOrEqual(0);
    expect($elapsed)->toBeLessThan(5.0);

    $this->getJson('/api/health')->assertOk()->assertJsonStructure(['status', 'checks']);
});

test('notification preferences page renders and persists settings', function () {
    $user = sweepUser('patient');
    $this->actingAs($user);

    $this->get('/notifications/preferences')->assertOk()->assertSee('Notification Preferences');

    $this->post('/notifications/preferences', [
        'email_enabled' => '1',
        'sms_enabled' => '1',
        'in_app_enabled' => '1',
        'frequency' => 'daily',
        'preferences' => ['appointment_booked' => '1', 'appointment_reminder' => '0'],
    ])->assertRedirect('/notifications/preferences');

    $prefs = \App\Models\NotificationPreference::where('user_id', $user->id)->firstOrFail();
    expect($prefs->frequency)->toBe('daily')
        ->and($prefs->appointment_booked)->toBeTrue()
        ->and($prefs->appointment_reminder)->toBeFalse();
});
