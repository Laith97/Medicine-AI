<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\KioskCheckinController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\CheckAccessRestrictions;
use App\Models\Appointment;
use App\Models\Claim;
use App\Models\ClearinghouseAccount;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Kiosk;
use App\Models\KioskCheckin;
use App\Models\KioskSession;
use App\Models\MonthlyInvoiceSetting;
use App\Models\Specialty;
use App\Models\StripeInvoice;
use App\Models\User;
use App\Services\ClaimSubmissionService;
use App\Services\EligibilityService;
use App\Services\ExcessCostBillingService;
use App\Services\FDADrugValidator;
use App\Services\MonthlyInvoiceService;
use App\Services\PredictiveAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase4BConcurrencyBillingReliabilityTest extends TestCase
{
    use RefreshDatabase;

    private function makeDoctor(): array
    {
        $hospital = Hospital::create([
            'name' => 'Hospital 4B ' . uniqid(),
            'email' => 'h4b-' . uniqid() . '@test.local',
            'is_active' => true,
        ]);
        $specialty = Specialty::firstOrCreate(
            ['slug' => 'general-4b'],
            ['name' => 'General 4B', 'is_active' => true]
        );
        $user = User::factory()->create([
            'role' => 'doctor',
            'hospital_id' => $hospital->id,
            'is_active' => true,
        ]);
        $doctor = Doctor::create([
            'user_id' => $user->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-4B-' . uniqid(),
            'years_of_experience' => 7,
            'consultation_fee' => 100,
            'is_active' => true,
        ]);

        return [$user, $doctor, $hospital];
    }

    public function test_excess_cost_billing_uses_dollars_and_deduplicates(): void
    {
        $user = new class extends User {
            protected $table = 'users';
            public function getExcessCost(): float { return 12.34; }
            public function getMonthlyCostEstimate(): float { return 62.34; }
        };
        $realUser = User::factory()->create([
            'role' => 'doctor',
            'monthly_cost_limit' => 50.00,
        ]);
        $user->id = $realUser->id;
        $user->monthly_cost_limit = 50.00;
        $user->exists = true;

        $service = app(ExcessCostBillingService::class);
        $service->processUserExcessCost($user);
        $service->processUserExcessCost($user); // Second call must deduplicate

        $invoices = StripeInvoice::where('user_id', $realUser->id)
            ->where('invoice_type', 'excess_cost')
            ->get();

        $this->assertCount(1, $invoices);
        $this->assertEquals(12.34, (float) $invoices->first()->amount_due);
        $this->assertIsArray($invoices->first()->metadata);
        $this->assertSame('excess_cost', $invoices->first()->metadata['type'] ?? null);
    }

    public function test_monthly_invoice_service_respects_yearly_billing_cycle(): void
    {
        $user = User::factory()->create(['role' => 'doctor']);
        MonthlyInvoiceSetting::create([
            'user_id' => $user->id,
            'billing_amount' => 1000.00,
            'monthly_price' => 100.00,
            'yearly_price' => 1000.00,
            'grace_period_days' => 7,
            'is_active' => true,
        ]);

        // Existing yearly invoice 2 months ago
        $existing = StripeInvoice::create([
            'user_id' => $user->id,
            'stripe_invoice_id' => 'yearly_test_' . uniqid(),
            'invoice_type' => 'yearly',
            'invoice_month' => now()->subMonths(2)->month,
            'invoice_year' => now()->subMonths(2)->year,
            'amount_due' => 1000.00,
            'amount_paid' => 1000.00,
            'status' => 'paid',
            'currency' => 'usd',
            'due_date' => now()->addMonths(10),
        ]);
        $existing->created_at = now()->subMonths(2);
        $existing->saveQuietly();

        $service = app(MonthlyInvoiceService::class);
        $ref = new \ReflectionMethod($service, 'shouldCreateInvoiceForUser');
        $ref->setAccessible(true);

        $this->assertFalse($ref->invoke($service, $user->fresh('monthlyInvoiceSetting'), now()));
    }

    public function test_stripe_invoice_blocks_unsafe_unserialize_object_injection(): void
    {
        $invoice = new StripeInvoice();
        $payload = 'a:1:{i:0;O:8:"stdClass":1:{s:4:"evil";b:1;}}';
        $this->assertNull($invoice->getInvoiceUrlAttribute($payload));
        $this->assertNull($invoice->getInvoicePdfAttribute($payload));

        $jsonArray = json_encode(['https://stripe.example/inv/123']);
        $this->assertSame('https://stripe.example/inv/123', $invoice->getInvoiceUrlAttribute($jsonArray));
        $this->assertSame('https://stripe.example/inv/123', $invoice->getInvoicePdfAttribute($jsonArray));
    }

    public function test_predictive_analytics_rejects_unsigned_or_tampered_model_file(): void
    {
        $relPath = 'app/models/test_unsigned_4b.rbx';
        $fullPath = storage_path($relPath);
        @mkdir(dirname($fullPath), 0755, true);
        file_put_contents($fullPath, 'O:8:"stdClass":0:{}');

        try {
            $service = app(PredictiveAnalyticsService::class);
            $ref = new \ReflectionMethod($service, 'loadVerifiedClassifier');
            $ref->setAccessible(true);

            // Missing .sig -> rejected
            $this->assertNull($ref->invoke($service, $relPath));

            // Invalid .sig -> rejected
            file_put_contents($fullPath . '.sig', 'deadbeef');
            $this->assertNull($ref->invoke($service, $relPath));
        } finally {
            @unlink($fullPath);
            @unlink($fullPath . '.sig');
        }
    }

    public function test_check_access_restrictions_uses_config_flag(): void
    {
        $user = User::factory()->create(['role' => 'doctor', 'is_active' => true]);
        $this->actingAs($user);

        Config::set('billing.enforce_access_restrictions', false);
        $middleware = app(CheckAccessRestrictions::class);
        $request = Request::create('/doctor/dashboard', 'GET');

        $response = $middleware->handle($request, fn () => response('ok', 200));
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        Config::set('stripe.webhook_secret', 'whsec_test_secret_4b');
        $response = $this->postJson('/webhooks/stripe', ['id' => 'evt_123'], ['Stripe-Signature' => 'invalid']);
        $this->assertContains($response->getStatusCode(), [400, 404]);

        $controller = app(WebhookController::class);
        $req = Request::create('/webhooks/stripe', 'POST', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 'invalid'], '{"id":"evt_123"}');
        $this->assertSame(400, $controller->handle($req)->getStatusCode());
    }

    public function test_fda_drug_validator_does_not_cache_outages_and_handles_case_insensitive_gender(): void
    {
        Cache::flush();

        Http::fakeSequence()
            ->push(['error' => 'down'], 503)
            ->push(['error' => 'down'], 503)
            ->push(['error' => 'down'], 503)
            ->push(['results' => [['warnings' => ['Warn'], 'contraindications' => ['Contraindicated in pregnancy.']]]], 200)
            ->push(['results' => []], 200)
            ->push(['results' => []], 200);

        $validator = app(FDADrugValidator::class);

        $first = $validator->validateMedication('TestDrug4B', 28, 'Female');
        $this->assertSame('unavailable', $first['validation_status']);

        // Because outages are not cached, the second call hits openFDA again
        $second = $validator->validateMedication('TestDrug4B', 28, 'FEMALE');
        $this->assertSame('high_risk', $second['validation_status']);
        $this->assertTrue($second['risk_indicators']['pregnancy_contraindication']);
    }

    public function test_availability_controller_allows_adjacent_slots_and_blocks_overlaps(): void
    {
        [$doctorUser, $doctor] = $this->makeDoctor();

        // First slot: 09:00 - 10:00
        $this->actingAs($doctorUser)->post(route('doctor.availability.store'), [
            'day_of_week' => 'monday',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'slot_duration' => 30,
            'max_bookings_per_slot' => 1,
        ])->assertRedirect(route('doctor.availability.index'));

        // Adjacent back-to-back slot: 10:00 - 11:00 -> MUST SUCCEED
        $this->actingAs($doctorUser)->post(route('doctor.availability.store'), [
            'day_of_week' => 'monday',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'slot_duration' => 30,
            'max_bookings_per_slot' => 1,
        ])->assertRedirect(route('doctor.availability.index'));

        // Overlapping slot: 09:30 - 10:30 -> MUST FAIL
        $this->actingAs($doctorUser)->post(route('doctor.availability.store'), [
            'day_of_week' => 'monday',
            'start_time' => '09:30',
            'end_time' => '10:30',
            'slot_duration' => 30,
            'max_bookings_per_slot' => 1,
        ])->assertSessionHasErrors('error');

        $this->assertSame(2, $doctor->availabilitySlots()->count());
    }

    public function test_eligibility_service_has_no_destructor(): void
    {
        $this->assertFalse(method_exists(EligibilityService::class, '__destruct'));
    }

    public function test_claim_submission_blocks_already_submitted_claims(): void
    {
        [$doctorUser, , $hospital] = $this->makeDoctor();
        $patient = User::factory()->create(['role' => 'patient']);

        $account = new ClearinghouseAccount([
            'hospital_id' => $hospital->id,
            'provider' => 'availity',
            'name' => 'Availity 4B',
            'is_active' => true,
        ]);
        $account->setCredentials(['api_key' => 'k', 'api_secret' => 's']);
        $account->save();

        $submission = \App\Models\ClearinghouseSubmission::create([
            'clearinghouse_account_id' => $account->id,
            'batch_id' => 'BATCH-4B-' . uniqid(),
            'submission_type' => '837P',
            'status' => 'pending',
            'claim_count' => 1,
            'total_amount' => 100.00,
            'edi_content' => 'ISA*00*TEST~',
        ]);

        $claim = Claim::create([
            'doctor_id' => $doctorUser->id,
            'patient_id' => $patient->id,
            'claim_status' => 'pending',
            'expected_amount' => 100.00,
            'clearinghouse_submission_id' => $submission->id,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('already been submitted');
        app(ClaimSubmissionService::class)->submitClaims(collect([$claim]), $account, '837P');
    }

    public function test_kiosk_checkin_prevents_duplicate_under_lock(): void
    {
        [$doctorUser, $doctor] = $this->makeDoctor();
        $patient = User::factory()->create(['role' => 'patient']);
        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->addHour(),
            'appointment_end' => now()->addHours(2),
            'status' => 'confirmed',
            'appointment_type' => 'in_person',
            'reason' => 'Visit',
            'fee' => 100,
        ]);
        $kiosk = Kiosk::create([
            'name' => 'Kiosk 4B',
            'serial_number' => 'SN-4B-' . uniqid(),
            'location' => 'Lobby',
            'status' => 'active',
        ]);
        $session = KioskSession::create([
            'kiosk_id' => $kiosk->id,
            'session_id' => 'ksess-4b-' . uniqid(),
            'status' => 'active',
            'start_time' => now(),
        ]);

        $controller = app(KioskCheckinController::class);
        $makeReq = function () use ($session, $doctorUser) {
            $req = Request::create('/api/kiosk/checkin', 'POST', [
                'kiosk_session_id' => $session->session_id,
                'verification_method' => 'qr_code',
            ]);
            $req->setUserResolver(fn () => $doctorUser);
            $req->attributes->set('kiosk_doctor_id', $doctorUser->doctor->id);
            return $req;
        };

        $first = $controller->checkin($makeReq(), $appointment);
        $this->assertSame(200, $first->getStatusCode());

        $second = $controller->checkin($makeReq(), $appointment->fresh());
        $this->assertSame(409, $second->getStatusCode());
        $this->assertSame(1, KioskCheckin::where('appointment_id', $appointment->id)->count());
    }
}
