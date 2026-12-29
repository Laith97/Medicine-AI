<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ChatSession;
use App\Models\Claim;
use App\Models\ClearinghouseAccount;
use App\Models\ClinicalDocumentationIntelligence;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\DoctorKioskConfig;
use App\Models\DoctorLandingPage;
use App\Models\Hospital;
use App\Models\KioskPayment;
use App\Models\KioskSession;
use App\Models\Specialty;
use App\Models\User;
use App\Services\PublicChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class Phase3BKioskClinicalIdorTest extends TestCase
{
    use RefreshDatabase;

    private function makeDoctor(?Hospital $hospital = null, array $doctorOverrides = []): array
    {
        $specialty = Specialty::firstOrCreate(
            ['slug' => 'internal-med-3b'],
            ['name' => 'Internal Medicine 3B', 'is_active' => true]
        );
        $user = User::factory()->create([
            'role' => 'doctor',
            'hospital_id' => $hospital?->id,
            'is_active' => true,
        ]);
        $doctor = Doctor::create(array_merge([
            'user_id' => $user->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-' . uniqid(),
            'years_of_experience' => 7,
            'consultation_fee' => 150,
            'is_active' => true,
        ], $doctorOverrides));

        return [$user, $doctor];
    }

    private function createKioskConfig(Doctor $doctor, bool $isActive = true): DoctorKioskConfig
    {
        return DoctorKioskConfig::create([
            'doctor_id' => $doctor->id,
            'clinic_name' => 'Test Clinic',
            'clinic_address' => '123 Main St',
            'contact_phone' => '555-0100',
            'kiosk_display_name' => 'Front Desk Kiosk',
            'kiosk_token' => 'kiosk_tok_' . Str::random(24),
            'is_active' => $isActive,
        ]);
    }

    private function createAppointment(Doctor $doctor, User $patient, array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->addDay(),
            'appointment_end' => now()->addDay()->addMinutes(30),
            'status' => 'confirmed',
            'appointment_type' => 'in_person',
            'reason' => 'Checkup',
            'fee' => 150,
        ], $overrides));
    }

    public function test_web_kiosk_requires_active_token_and_scopes_appointments_and_blocks_free_payment_bypass(): void
    {
        [, $doctorA] = $this->makeDoctor();
        [, $doctorB] = $this->makeDoctor();
        $patient = User::factory()->create(['role' => 'patient']);
        $configA = $this->createKioskConfig($doctorA, true);
        $inactiveConfig = $this->createKioskConfig($doctorB, false);
        $apptA = $this->createAppointment($doctorA, $patient, ['fee' => 150]);
        $apptB = $this->createAppointment($doctorB, $patient, ['fee' => 150]);

        // Missing token, ?doctor= only, invalid token, inactive token all get 403
        $this->get('/kiosk')->assertStatus(403);
        $this->get('/kiosk?doctor=' . $doctorA->id)->assertStatus(403);
        $this->get('/kiosk?token=bogus-token')->assertStatus(403);
        $this->get('/kiosk?token=' . $inactiveConfig->kiosk_token)->assertStatus(403);
        $this->get('/kiosk?token=' . $configA->kiosk_token . '&doctor=' . $doctorB->id)->assertStatus(403);

        // Valid token succeeds and sets session scope
        $this->get('/kiosk?token=' . $configA->kiosk_token)->assertStatus(200);
        $this->assertSame($doctorA->id, session('kiosk_doctor_id'));
        $this->assertSame($configA->id, session('kiosk_config_id'));

        // Cross-doctor appointment access on web kiosk returns 403
        $this->get(route('kiosk.checkin.verify', $apptB))->assertStatus(403);
        $this->get(route('kiosk.payment.amount', $apptB))->assertStatus(403);

        // Payment bypass blocked when fee > 0 and no succeeded KioskPayment exists
        $kioskSession = KioskSession::create([
            'session_id' => 'ks_' . Str::random(16),
            'start_time' => now(),
            'status' => 'active',
            'session_data' => ['doctor_id' => $doctorA->id],
        ]);
        $resp = $this->withSession([
            'kiosk_doctor_id' => $doctorA->id,
            'kiosk_config_id' => $configA->id,
            'kiosk_session_id' => $kioskSession->session_id,
            'kiosk_isolated' => true,
        ])->post(route('kiosk.payment.process', $apptA));

        $resp->assertRedirect();
        $this->assertNotEquals(route('kiosk.payment.receipt', $apptA), $resp->headers->get('Location'));
    }

    public function test_api_kiosk_enforces_device_token_scope_payment_intent_match_and_refund_rbac(): void
    {
        $hospitalA = Hospital::create(['name' => 'Hosp A ' . uniqid(), 'email' => 'ha-' . uniqid() . '@test.local', 'is_active' => true]);
        $hospitalB = Hospital::create(['name' => 'Hosp B ' . uniqid(), 'email' => 'hb-' . uniqid() . '@test.local', 'is_active' => true]);

        [$doctorUserA, $doctorA] = $this->makeDoctor($hospitalA);
        [, $doctorB] = $this->makeDoctor($hospitalB);
        $hospitalAdminB = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalB->id]);
        $patient = User::factory()->create(['role' => 'patient']);

        $configA = $this->createKioskConfig($doctorA, true);
        $apptA = $this->createAppointment($doctorA, $patient);
        $apptB = $this->createAppointment($doctorB, $patient);

        $session = KioskSession::create([
            'session_id' => 'ks_api_' . Str::random(16),
            'start_time' => now(),
            'status' => 'active',
            'session_data' => ['doctor_id' => $doctorA->id],
        ]);
        $payment = KioskPayment::create([
            'appointment_id' => $apptA->id,
            'kiosk_session_id' => $session->session_id,
            'stripe_payment_intent' => 'pi_expected_12345',
            'amount' => 15000,
            'currency' => 'usd',
            'status' => 'succeeded',
        ]);

        // Unauthenticated -> 401
        $this->getJson("/api/appointments/{$apptA->id}/details")->assertStatus(401);

        // Invalid token -> 401 (use per-request headers so default headers aren't polluted)
        $this->getJson("/api/appointments/{$apptA->id}/details", ['X-Kiosk-Token' => 'invalid-tok'])
            ->assertStatus(401);

        // Patient -> 403
        $this->actingAs($patient, 'sanctum')
            ->getJson("/api/appointments/{$apptA->id}/details")
            ->assertStatus(403);

        // Valid device token for doctorA: can read apptA, blocked from apptB
        $this->getJson("/api/appointments/{$apptA->id}/details", ['X-Kiosk-Token' => $configA->kiosk_token])
            ->assertStatus(200);

        $this->getJson("/api/appointments/{$apptB->id}/details", ['X-Kiosk-Token' => $configA->kiosk_token])
            ->assertStatus(403);

        // confirmPayment rejects mismatched payment_intent_id
        $this->postJson("/api/payments/{$payment->id}/confirm", [
                'payment_intent_id' => 'pi_wrong_99999',
            ], ['X-Kiosk-Token' => $configA->kiosk_token])
            ->assertStatus(422);

        // refundPayment blocks patient, doctor, and cross-hospital admin
        $this->actingAs($patient, 'sanctum')
            ->postJson("/api/payments/{$payment->id}/refund")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/payments/{$payment->id}/refund")
            ->assertStatus(403);
        $this->actingAs($hospitalAdminB, 'sanctum')
            ->postJson("/api/payments/{$payment->id}/refund")
            ->assertStatus(403);
    }

    public function test_ai_documentation_fails_closed_and_uses_doctor_profile_id(): void
    {
        [$doctorUserA, $doctorA] = $this->makeDoctor();
        [$doctorUserB, $doctorB] = $this->makeDoctor();
        $patient = User::factory()->create(['role' => 'patient']);

        $apptA = $this->createAppointment($doctorA, $patient);
        $apptB = $this->createAppointment($doctorB, $patient);

        $docB = ClinicalDocumentationIntelligence::create([
            'patient_id' => $patient->id,
            'appointment_id' => $apptB->id,
            'generated_from_transcription_id' => null,
            'chief_complaint' => 'Private complaint',
        ]);

        // Owning doctor A gets 404 (no doc yet) — NOT 403, proving doctors.id comparison works
        $this->actingAs($doctorUserA)
            ->getJson("/ai/documentation/appointment/{$apptA->id}")
            ->assertStatus(404);

        // Doctor A blocked from doctor B's appointment documentation
        $this->actingAs($doctorUserA)
            ->getJson("/ai/documentation/appointment/{$apptB->id}")
            ->assertStatus(403);

        // Doctor A blocked from validating or exporting doctor B's doc (even when transcription_id is null)
        $this->actingAs($doctorUserA)
            ->postJson("/ai/documentation/{$docB->id}/validate", [])
            ->assertStatus(403);

        $this->actingAs($doctorUserA)
            ->get("/ai/documentation/{$docB->id}/export")
            ->assertStatus(403);
    }

    public function test_diagnosis_serve_voice_file_does_not_guess_files_on_empty_path(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('public/audio/voice_transcriptions/other_' . time() . '_abc.mp3', 'secret-audio');

        [$doctorUser] = $this->makeDoctor();
        $patient = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUser->id]);

        $diagnosis = Diagnosis::create([
            'doctor_id' => $doctorUser->id,
            'patient_id' => $patient->id,
            'type' => 'manual',
            'diagnosis_text' => 'Test diagnosis',
            'voice_files' => [''],
        ]);

        $this->actingAs($doctorUser)
            ->get(route('diagnosis.voice', $diagnosis))
            ->assertStatus(404);
    }

    public function test_patient_management_store_does_not_use_hardcoded_password_or_auto_verify(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [$doctorUser] = $this->makeDoctor();
        $email = 'newpatient-' . uniqid() . '@example.test';

        $this->actingAs($doctorUser)
            ->post(route('doctor.patients.store'), [
                'name' => 'Jane Doe',
                'email' => $email,
                'phone' => '555-0199',
                'age' => 34,
                'gender' => 'female',
            ])
            ->assertRedirect();

        $created = User::where('email', $email)->firstOrFail();
        $this->assertFalse(Hash::check('patient123', $created->password));
        $this->assertNull($created->email_verified_at);
        $this->assertTrue((bool) $created->requires_password_reset);
    }

    public function test_openai_patient_diagnoses_and_ai_analyses_block_unrelated_doctor(): void
    {
        [$doctorUserA] = $this->makeDoctor();
        [$doctorUserB] = $this->makeDoctor();
        $patientOfB = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserB->id]);

        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/doctor/patient-management/patient-diagnoses/{$patientOfB->id}")
            ->assertStatus(403);

        $this->actingAs($doctorUserA)
            ->getJson("/ai/patients/{$patientOfB->id}/ai-analyses")
            ->assertStatus(403);
    }

    public function test_doctor_claims_store_blocks_unrelated_patient(): void
    {
        [$doctorUserA] = $this->makeDoctor();
        [$doctorUserB] = $this->makeDoctor();
        $patientOfB = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserB->id]);

        $this->actingAs($doctorUserA)
            ->post(route('doctor.claims.store'), [
                'patient_id' => $patientOfB->id,
                'diagnosis_text' => 'Test dx',
                'procedure_text' => 'Test proc',
                'payer' => 'Acme Payer',
                'expected_amount' => 250,
            ])
            ->assertStatus(403);
    }

    public function test_hospital_admin_submit_to_clearinghouse_blocks_cross_hospital_claims(): void
    {
        $hospitalA = Hospital::create(['name' => 'Claim Hosp A ' . uniqid(), 'email' => 'ca-' . uniqid() . '@test.local', 'is_active' => true]);
        $hospitalB = Hospital::create(['name' => 'Claim Hosp B ' . uniqid(), 'email' => 'cb-' . uniqid() . '@test.local', 'is_active' => true]);

        $adminA = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalA->id]);
        [$doctorUserA] = $this->makeDoctor($hospitalA);
        [$doctorUserB] = $this->makeDoctor($hospitalB);
        $patient = User::factory()->create(['role' => 'patient']);

        $claimA = Claim::create(['claim_id' => 'CLM-A-' . uniqid(), 'patient_id' => $patient->id, 'doctor_id' => $doctorUserA->id]);
        $claimB = Claim::create(['claim_id' => 'CLM-B-' . uniqid(), 'patient_id' => $patient->id, 'doctor_id' => $doctorUserB->id]);

        $account = new ClearinghouseAccount([
            'provider' => 'test_ch',
            'name' => 'Test Clearinghouse',
            'is_active' => true,
        ]);
        $account->setCredentials(['api_key' => 'test-key']);
        $account->save();

        $this->actingAs($adminA)
            ->postJson(route('hospital-admin.claims.submit-to-clearinghouse'), [
                'claim_ids' => [$claimA->id, $claimB->id],
                'clearinghouse_account_id' => $account->id,
            ])
            ->assertStatus(403);
    }

    public function test_public_chat_does_not_call_ai_when_disabled(): void
    {
        [, $doctor] = $this->makeDoctor(null, ['ai_chat_enabled' => false]);
        $username = 'drtest' . uniqid();
        DoctorLandingPage::create([
            'doctor_id' => $doctor->id,
            'username' => $username,
            'is_published' => true,
        ]);
        $session = ChatSession::create([
            'session_id' => 'chat_' . Str::random(16),
            'doctor_id' => $doctor->id,
            'visitor_ip' => '127.0.0.1',
        ]);

        $mock = Mockery::mock(PublicChatService::class);
        $mock->shouldNotReceive('generateBotResponse');
        $mock->shouldNotReceive('detectLanguage');
        $this->app->instance(PublicChatService::class, $mock);

        $this->postJson(route('doctor.public-chat.send', $username), [
            'session_id' => $session->session_id,
            'message' => 'Hello doctor',
        ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'bot_response' => null,
            ]);
    }
}
