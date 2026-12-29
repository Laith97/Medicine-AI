<?php

namespace Tests\Feature;

use App\Http\Middleware\EligibilityAccessControl;
use App\Http\Middleware\EnsureUserIsDoctor;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\HospitalAdminMiddleware;
use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Prescription;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Phase3ARbacRoutingTest extends TestCase
{
    use RefreshDatabase;

    private function createDoctorUser(?Hospital $hospital = null, bool $isActive = true): array
    {
        $specialty = Specialty::firstOrCreate(
            ['slug' => 'general-medicine-test'],
            ['name' => 'General Medicine Test', 'is_active' => true]
        );
        $user = User::factory()->create([
            'role' => 'doctor',
            'hospital_id' => $hospital?->id,
            'is_active' => $isActive,
        ]);
        $doctor = Doctor::create([
            'user_id' => $user->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-' . uniqid(),
            'years_of_experience' => 5,
            'consultation_fee' => 100,
            'is_active' => $isActive,
        ]);

        return [$user, $doctor];
    }

    public function test_ensure_user_role_supports_variadic_roles_and_sub_user_inheritance(): void
    {
        $middleware = new EnsureUserRole();
        $admin = User::factory()->create(['role' => 'admin']);
        $hospitalAdmin = User::factory()->create(['role' => 'hospital_admin']);
        [$doctorUser] = $this->createDoctorUser();
        $subUser = User::factory()->create([
            'role' => 'sub_user',
            'is_sub_user' => true,
            'parent_user_id' => $doctorUser->id,
            'is_active' => true,
        ]);
        $patient = User::factory()->create(['role' => 'patient']);

        $ok = fn () => new Response('OK', 200);

        foreach ([$admin, $hospitalAdmin, $doctorUser, $subUser] as $allowed) {
            Auth::login($allowed);
            $request = Request::create('/test', 'GET');
            $response = $middleware->handle($request, $ok, 'admin', 'hospital_admin', 'doctor');
            $this->assertSame(200, $response->getStatusCode(), "Expected role {$allowed->role} to pass");
        }

        Auth::login($patient);
        $request = Request::create('/test', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $response = $middleware->handle($request, $ok, 'admin', 'hospital_admin', 'doctor');
        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_eligibility_access_control_allows_clinical_roles_and_blocks_patient(): void
    {
        $middleware = new EligibilityAccessControl();
        $ok = fn () => new Response('OK', 200);

        [$doctorUser] = $this->createDoctorUser();
        $hospitalAdmin = User::factory()->create(['role' => 'hospital_admin']);
        $patient = User::factory()->create(['role' => 'patient']);

        Auth::login($doctorUser);
        $this->assertSame(200, $middleware->handle(Request::create('/api/eligibility/check', 'POST'), $ok, 'eligibility.check')->getStatusCode());

        Auth::login($hospitalAdmin);
        $this->assertSame(200, $middleware->handle(Request::create('/api/eligibility/check', 'POST'), $ok, 'eligibility.check')->getStatusCode());

        Auth::login($patient);
        $this->assertSame(403, $middleware->handle(Request::create('/api/eligibility/check', 'POST'), $ok, 'eligibility.check')->getStatusCode());
    }

    public function test_impersonation_session_key_cannot_bypass_role_middleware_and_inactive_sub_user_is_blocked(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        [$doctorUser] = $this->createDoctorUser();
        $inactiveSubUser = User::factory()->create([
            'role' => 'sub_user',
            'is_sub_user' => true,
            'parent_user_id' => $doctorUser->id,
            'is_active' => false,
        ]);

        // Patient with forged impersonating_admin_id must still be blocked by EnsureUserIsDoctor & HospitalAdminMiddleware
        $this->actingAs($patient)
            ->withSession(['impersonating_admin_id' => 999999])
            ->getJson('/doctor/appointments')
            ->assertStatus(403);

        $hospitalMw = new HospitalAdminMiddleware();
        $this->actingAs($patient);
        session(['impersonating_admin_id' => 999999]);
        $caught = false;
        try {
            $hospitalMw->handle(Request::create('/hospital-admin/dashboard', 'GET'), fn () => new Response('OK', 200));
        } catch (HttpException $e) {
            $caught = $e->getStatusCode() === 403;
        }
        $this->assertTrue($caught, 'HospitalAdminMiddleware must reject patient even with impersonating_admin_id');

        // Deactivated sub-user must be rejected by EnsureUserIsDoctor
        $doctorMw = new EnsureUserIsDoctor();
        $this->actingAs($inactiveSubUser);
        $request = Request::create('/doctor/appointments', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $request->setLaravelSession(session()->driver());
        $response = $doctorMw->handle($request, fn () => new Response('OK', 200));
        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_return_to_admin_rejects_ip_mismatch_and_uses_admin_guard_on_valid_return(): void
    {
        $admin = Admin::create([
            'name' => 'Super Admin',
            'email' => 'superadmin-' . uniqid() . '@example.test',
            'password' => bcrypt('StrongPass!123'),
        ]);
        [$doctorUser] = $this->createDoctorUser();

        // IP mismatch must fail and redirect to admin.login
        $this->actingAs($doctorUser, 'web')
            ->withSession([
                'impersonating_admin_id' => $admin->id,
                'impersonating_admin_name' => $admin->name,
                'impersonating_user_id' => $doctorUser->id,
                'admin_impersonation_started_at' => now()->timestamp,
                'admin_impersonation_ip' => '203.0.113.99',
            ])
            ->post('/return-to-admin')
            ->assertRedirect(route('admin.login'));

        $this->assertFalse(Auth::guard('admin')->check());
        $this->assertFalse(Auth::guard('web')->check());

        // Matching IP must logout web guard and authenticate admin guard
        $this->actingAs($doctorUser, 'web')
            ->withSession([
                'impersonating_admin_id' => $admin->id,
                'impersonating_admin_name' => $admin->name,
                'impersonating_user_id' => $doctorUser->id,
                'admin_impersonation_started_at' => now()->timestamp,
                'admin_impersonation_ip' => '127.0.0.1',
            ])
            ->post('/return-to-admin')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(Auth::guard('admin')->check());
        $this->assertSame($admin->id, Auth::guard('admin')->id());
        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_prescription_show_authorization_and_delete_blocks_patient(): void
    {
        $hospitalA = Hospital::create(['name' => 'Hospital A ' . uniqid(), 'email' => 'ha-' . uniqid() . '@example.test', 'is_active' => true]);
        $hospitalB = Hospital::create(['name' => 'Hospital B ' . uniqid(), 'email' => 'hb-' . uniqid() . '@example.test', 'is_active' => true]);

        [$doctorUser, $doctor] = $this->createDoctorUser($hospitalA);
        [$otherDoctorUser] = $this->createDoctorUser($hospitalB);
        $patient = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $admin = User::factory()->create(['role' => 'admin']);
        $hospitalAdminA = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalA->id]);
        $hospitalAdminB = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalB->id]);

        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->addDay(),
            'appointment_end' => now()->addDay()->addMinutes(30),
            'status' => 'confirmed',
            'appointment_type' => 'in_person',
            'reason' => 'Follow up',
        ]);

        $prescription = Prescription::create([
            'appointment_id' => $appointment->id,
            'doctor_id' => $doctorUser->id,
            'patient_id' => $patient->id,
            'medication_name' => 'Amoxicillin',
            'dosage' => '500mg',
            'form' => 'capsule',
            'route' => 'oral',
            'quantity' => 21,
            'frequency' => 'TID',
            'duration' => '7 days',
        ]);

        // Authorized actors must NOT hit 403 or missing hasRole() crash
        foreach ([$doctorUser, $patient, $admin, $hospitalAdminA] as $actor) {
            $resp = $this->actingAs($actor)->get(route('prescriptions.show', $prescription));
            $this->assertNotSame(403, $resp->getStatusCode(), "Expected {$actor->role} to be authorized");
            $this->assertNotSame(500, $resp->getStatusCode(), "Expected {$actor->role} not to hit 500");
        }

        // Cross-hospital admin, unrelated doctor, unrelated patient must get 403
        foreach ([$hospitalAdminB, $otherDoctorUser, $otherPatient] as $denied) {
            $this->actingAs($denied)
                ->get(route('prescriptions.show', $prescription))
                ->assertStatus(403);
        }

        // Patient must be blocked from deleting prescription
        $this->actingAs($patient)
            ->deleteJson(route('prescriptions.destroy', $prescription))
            ->assertStatus(403);
    }

    public function test_sub_user_toggle_status_persists_change(): void
    {
        [$doctorUser] = $this->createDoctorUser();
        $subUser = User::factory()->create([
            'role' => 'sub_user',
            'is_sub_user' => true,
            'parent_user_id' => $doctorUser->id,
            'is_active' => true,
        ]);

        $this->actingAs($doctorUser)
            ->patch(route('sub-users.toggle-status', $subUser))
            ->assertRedirect(route('sub-users.index'));
        $this->assertFalse((bool) $subUser->fresh()->is_active);

        $this->actingAs($doctorUser)
            ->patch(route('sub-users.toggle-status', $subUser))
            ->assertRedirect(route('sub-users.index'));
        $this->assertTrue((bool) $subUser->fresh()->is_active);
    }

    public function test_shadowed_claims_routes_resolve_to_dedicated_actions(): void
    {
        $expected = [
            'hospital-admin/claims/clearinghouse-accounts' => 'getClearinghouseAccounts',
            'hospital-admin/claims/submissions' => 'getSubmissions',
            'hospital-admin/claims/failed-submissions' => 'getFailedSubmissions',
            'hospital-admin/claims/compliance-report' => 'generateComplianceReport',
            'hospital-admin/claims/violation-report' => 'generateViolationReport',
        ];

        $routes = Route::getRoutes();
        foreach ($expected as $uri => $method) {
            $matched = $routes->match(Request::create('/' . $uri, 'GET'));
            $this->assertStringEndsWith('@' . $method, $matched->getActionName(), "Route /{$uri} should match {$method}");
        }
    }

    public function test_protected_clinical_and_ai_routes_reject_patients(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)->getJson('/ai/ambient-listening')->assertStatus(403);
        $this->actingAs($patient)->postJson('/ai/patient-summary', [])->assertStatus(403);
        $this->actingAs($patient)->getJson('/doctor/cases-overview')->assertStatus(403);
        $this->actingAs($patient)->getJson('/clinical/monitoring')->assertStatus(403);
        $this->actingAs($patient)->getJson('/api/doctor/waitlist/dashboard')->assertStatus(403);
    }

    public function test_admin_user_patient_analyses_route_resolves(): void
    {
        $this->assertTrue(Route::has('admin.users.patient-analyses'));
        $route = Route::getRoutes()->getByName('admin.users.patient-analyses');
        $action = $route->getActionName();
        [$cls, $method] = explode('@', $action);
        $this->assertTrue(method_exists($cls, $method), "{$action} should exist");
    }
}
