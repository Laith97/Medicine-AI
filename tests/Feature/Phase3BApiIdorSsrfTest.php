<?php

namespace Tests\Feature;

use App\Http\Middleware\AnalyticsAccess;
use App\Http\Requests\GenerateHEPRequest;
use App\Http\Requests\ManageHEPAssignmentRequest;
use App\Models\Appointment;
use App\Models\ClinicalAlert;
use App\Models\ClinicalAlertRule;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\HepAssignment;
use App\Models\HepProgram;
use App\Models\Hospital;
use App\Models\InsuranceProvider;
use App\Models\PatientData;
use App\Models\PatientInsurance;
use App\Models\Specialty;
use App\Models\User;
use App\Services\ComplianceWebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class Phase3BApiIdorSsrfTest extends TestCase
{
    use RefreshDatabase;

    private function makeDoctor(?Hospital $hospital = null): array
    {
        $specialty = Specialty::firstOrCreate(
            ['slug' => 'cardio-3b2'],
            ['name' => 'Cardiology 3B2', 'is_active' => true]
        );
        $user = User::factory()->create([
            'role' => 'doctor',
            'hospital_id' => $hospital?->id,
            'is_active' => true,
        ]);
        $doctor = Doctor::create([
            'user_id' => $user->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-' . uniqid(),
            'years_of_experience' => 6,
            'consultation_fee' => 120,
            'is_active' => true,
        ]);

        return [$user, $doctor];
    }

    private function makeAppointment(Doctor $doctor, User $patient): Appointment
    {
        return Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->addDay(),
            'appointment_end' => now()->addDay()->addMinutes(30),
            'status' => 'confirmed',
            'appointment_type' => 'in_person',
            'reason' => 'Checkup',
            'fee' => 120,
        ]);
    }

    public function test_prediction_store_enforces_patient_match_and_role_ownership(): void
    {
        [$doctorUserA] = $this->makeDoctor();
        [, $doctorB] = $this->makeDoctor();
        $patient1 = User::factory()->create(['role' => 'patient']);
        $patient2 = User::factory()->create(['role' => 'patient']);
        $apptB = $this->makeAppointment($doctorB, $patient1);

        // Patient forbidden
        $this->actingAs($patient1, 'sanctum')
            ->postJson('/api/predictions', ['patient_id' => $patient1->id, 'appointment_id' => $apptB->id])
            ->assertStatus(403);

        // Mismatched patient/appointment rejected
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson('/api/predictions', ['patient_id' => $patient2->id, 'appointment_id' => $apptB->id])
            ->assertStatus(422);

        // Cross-doctor appointment rejected
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson('/api/predictions', ['patient_id' => $patient1->id, 'appointment_id' => $apptB->id])
            ->assertStatus(403);
    }

    public function test_sms_settings_enforce_hospital_ownership(): void
    {
        $hospitalA = Hospital::create(['name' => 'SMS Hosp A ' . uniqid(), 'email' => 'sa-' . uniqid() . '@test.local', 'is_active' => true]);
        $hospitalB = Hospital::create(['name' => 'SMS Hosp B ' . uniqid(), 'email' => 'sb-' . uniqid() . '@test.local', 'is_active' => true]);
        $adminA = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalA->id]);

        $this->actingAs($adminA, 'sanctum')
            ->getJson("/api/hospital/{$hospitalA->id}/sms-settings")
            ->assertStatus(200);

        $this->actingAs($adminA, 'sanctum')
            ->getJson("/api/hospital/{$hospitalB->id}/sms-settings")
            ->assertStatus(403);

        $this->actingAs($adminA, 'sanctum')
            ->putJson("/api/hospital/{$hospitalB->id}/sms-settings", ['sms_provider' => 'log'])
            ->assertStatus(403);
    }

    public function test_eligibility_and_patient_insurance_close_idors_and_use_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [$doctorUserA] = $this->makeDoctor();
        [$doctorUserB] = $this->makeDoctor();

        $patientA = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserA->id]);
        $patientB = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserB->id]);

        $pdA = PatientData::create([
            'name' => $patientA->name,
            'age' => 30,
            'gender' => 'male',
            'symptoms' => json_encode(['cough']),
            'user_id' => $doctorUserA->id,
            'assigned_patient_id' => $patientA->id,
        ]);
        $pdB = PatientData::create([
            'name' => $patientB->name,
            'age' => 40,
            'gender' => 'female',
            'symptoms' => json_encode(['fever']),
            'user_id' => $doctorUserB->id,
            'assigned_patient_id' => $patientB->id,
        ]);

        $provider = InsuranceProvider::create([
            'name' => 'Test Insurer',
            'api_endpoint' => 'https://insurer.example.test',
            'api_key' => 'secret-key-123',
        ]);
        $insB = PatientInsurance::create([
            'patient_id' => $pdB->id,
            'insurance_provider_id' => $provider->id,
            'policy_number' => 'POL-B-999',
            'subscriber_id' => 'SUB-B-999',
            'relationship_to_subscriber' => 'self',
            'effective_date' => now()->toDateString(),
        ]);

        // Cross-doctor Eligibility & PatientInsurance access denied
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson('/api/eligibility/check', ['patient_insurance_id' => $insB->id, 'service_type' => 'office_visit'])
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/eligibility/{$pdB->id}/status")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/patient-insurance?patient_id={$pdB->id}")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/patient-insurance/{$insB->id}")
            ->assertStatus(403);

        // Batch results owner check
        Cache::put('eligibility_batch_owner:batch_test_1', $doctorUserB->id, now()->addHour());
        Cache::put('eligibility_batch:batch_test_1', ['ok' => true], now()->addHour());
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson('/api/eligibility/batch/batch_test_1/results')
            ->assertStatus(403);

        // store() requires valid patient_id and saves card on private local disk with UUID name
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/patient-insurance', [
                'insurance_provider_id' => $provider->id,
                'policy_number' => 'POL-NO-PATIENT',
                'member_id' => 'MEM-1',
                'effective_date' => now()->toDateString(),
                'expiration_date' => now()->addYear()->toDateString(),
            ])
            ->assertStatus(422);

        $file = UploadedFile::fake()->create('my-secret-card.pdf', 100, 'application/pdf');
        $resp = $this->actingAs($admin, 'sanctum')
            ->post('/api/patient-insurance', [
                'patient_id' => $pdA->id,
                'insurance_provider_id' => $provider->id,
                'policy_number' => 'POL-A-123',
                'member_id' => 'MEM-A-1',
                'effective_date' => now()->toDateString(),
                'expiration_date' => now()->addYear()->toDateString(),
                'insurance_card' => $file,
            ]);
        $resp->assertStatus(201);
        $localFiles = Storage::disk('local')->files('insurance_cards');
        $publicFiles = Storage::disk('public')->files('insurance_cards');
        $this->assertCount(1, $localFiles);
        $this->assertStringNotContainsString('my-secret-card', $localFiles[0]);
        $this->assertCount(0, $publicFiles);
    }

    public function test_clinical_monitoring_scopes_patients_alerts_and_rules(): void
    {
        [$doctorUserA] = $this->makeDoctor();
        [$doctorUserB] = $this->makeDoctor();
        $patientA = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserA->id]);
        $patientB = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserB->id]);

        $rule = ClinicalAlertRule::create([
            'name' => 'High HR',
            'algorithm_type' => 'news2',
            'severity' => 'high',
            'notification_channels' => ['database'],
        ]);
        $alertA = ClinicalAlert::create([
            'patient_id' => $patientA->id,
            'rule_id' => $rule->id,
            'severity' => 'high',
            'status' => 'triggered',
            'message' => 'Alert A',
            'trigger_data' => ['hr' => 130],
            'triggered_at' => now(),
        ]);
        $alertB = ClinicalAlert::create([
            'patient_id' => $patientB->id,
            'rule_id' => $rule->id,
            'severity' => 'high',
            'status' => 'triggered',
            'message' => 'Alert B',
            'trigger_data' => ['hr' => 140],
            'triggered_at' => now(),
        ]);

        // Patient blocked from getRules
        $this->actingAs($patientA, 'sanctum')
            ->getJson('/api/monitoring/rules')
            ->assertStatus(403);

        // Doctor A blocked from Doctor B's patient endpoints
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/monitoring/{$patientB->id}/vitals", ['vitals' => [['name' => 'hr', 'value' => 90]]])
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/monitoring/{$patientB->id}/labs", ['labs' => [['name' => 'wbc', 'value' => 7]]])
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/monitoring/{$patientB->id}/notes", ['note' => 'note'])
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/monitoring/patients/{$patientB->id}/scores")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/monitoring/patients/{$patientB->id}/insights")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/monitoring/alerts/{$alertB->id}/acknowledge")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/monitoring/alerts/{$alertB->id}/escalate")
            ->assertStatus(403);
        $this->actingAs($doctorUserA)
            ->get("/clinical/monitoring?patient_id={$patientB->id}")
            ->assertStatus(403);

        // getAlerts returns ONLY alertA for Doctor A
        $resp = $this->actingAs($doctorUserA, 'sanctum')
            ->getJson('/api/monitoring/alerts')
            ->assertStatus(200);
        $returnedIds = collect($resp->json())->pluck('id')->all();
        $this->assertContains($alertA->id, $returnedIds);
        $this->assertNotContains($alertB->id, $returnedIds);
    }

    public function test_document_acceleration_blocks_cross_doctor_documents_and_patients(): void
    {
        $this->withoutMiddleware(AnalyticsAccess::class);

        [$doctorUserA] = $this->makeDoctor();
        [$doctorUserB] = $this->makeDoctor();
        $patientB = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserB->id]);

        $docB = Document::create([
            'title' => 'Doc B',
            'document_type' => 'clinical_note',
            'created_by' => $doctorUserB->id,
        ]);
        $verB = DocumentVersion::create([
            'document_id' => $docB->id,
            'version_number' => 1,
            'content_hash' => hash('sha256', 'v1'),
            'changes_summary' => 'init',
            'change_reason' => 'initial',
            'changed_by' => $doctorUserB->id,
        ]);

        // Cross-doctor document access blocked
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/analytics/documents/{$docB->id}/enhance-ai", ['enhancement_type' => 'clarity'])
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/analytics/documents/{$docB->id}/compliance-check")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/analytics/documents/{$docB->id}/compliance-history")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/analytics/documents/{$docB->id}/versions")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/analytics/documents/{$docB->id}/versions/{$verB->id}/restore", ['reason' => 'test'])
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/analytics/documents/{$docB->id}/audit-trail")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/analytics/documents/{$docB->id}/versions/{$verB->id}/validate")
            ->assertStatus(403);

        // Cross-doctor patient section blocked (validates against users table, not patients)
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson('/api/analytics/documents/generate-patient-section', [
                'patient_id' => $patientB->id,
                'section_type' => 'assessment',
            ])
            ->assertStatus(403);
    }

    public function test_hep_gates_policies_requests_and_scoping(): void
    {
        $hospitalA = Hospital::create(['name' => 'HEP Hosp A ' . uniqid(), 'email' => 'hepa-' . uniqid() . '@test.local', 'is_active' => true]);
        $hospitalB = Hospital::create(['name' => 'HEP Hosp B ' . uniqid(), 'email' => 'hepb-' . uniqid() . '@test.local', 'is_active' => true]);

        [$doctorUserA, $doctorA] = $this->makeDoctor($hospitalA);
        [$doctorUserB, $doctorB] = $this->makeDoctor($hospitalB);
        $patientA = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserA->id]);
        $patientB = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUserB->id]);

        $diagA = Diagnosis::create(['doctor_id' => $doctorUserA->id, 'patient_id' => $patientA->id, 'type' => 'manual', 'diagnosis_text' => 'Back pain']);
        $diagB = Diagnosis::create(['doctor_id' => $doctorUserB->id, 'patient_id' => $patientB->id, 'type' => 'manual', 'diagnosis_text' => 'Knee pain']);

        $progA = HepProgram::create([
            'title' => 'Prog A', 'description' => 'Desc A', 'doctor_id' => $doctorA->id,
            'patient_id' => $patientA->id, 'diagnosis_id' => $diagA->id, 'duration_weeks' => 4, 'frequency_per_week' => 3,
        ]);
        $progB = HepProgram::create([
            'title' => 'Prog B', 'description' => 'Desc B', 'doctor_id' => $doctorB->id,
            'patient_id' => $patientB->id, 'diagnosis_id' => $diagB->id, 'duration_weeks' => 4, 'frequency_per_week' => 3,
        ]);
        HepAssignment::create([
            'hep_program_id' => $progA->id, 'patient_id' => $patientA->id,
            'assigned_by' => $doctorUserA->id, 'due_date' => now()->addWeeks(4),
        ]);

        // Gates registered and working
        $this->assertTrue(Gate::forUser($doctorUserA)->allows('viewAnalytics', User::class));
        $this->assertFalse(Gate::forUser($patientA)->allows('viewAnalytics', User::class));
        $this->assertTrue(Gate::forUser($doctorUserA)->allows('exportPatientData', User::class));
        $this->assertFalse(Gate::forUser($doctorUserA)->allows('exportAnalytics', User::class));

        // Patient calling /api/hep/programs?patient_id=B only gets their own program A
        $resp = $this->actingAs($patientA, 'sanctum')
            ->getJson("/api/hep/programs?patient_id={$patientB->id}")
            ->assertStatus(200);
        $ids = collect($resp->json('data'))->pluck('id')->all();
        $this->assertContains($progA->id, $ids);
        $this->assertNotContains($progB->id, $ids);

        // Doctor calling /api/hep/programs uses doctors.id (not users.id) and sees only progA
        $docResp = $this->actingAs($doctorUserA, 'sanctum')
            ->getJson('/api/hep/programs')
            ->assertStatus(200);
        $docIds = collect($docResp->json('data'))->pluck('id')->all();
        $this->assertContains($progA->id, $docIds);
        $this->assertNotContains($progB->id, $docIds);

        // FormRequests authorize cleanly without missing hasRole() or assigned_doctor_id crash
        $genReq = GenerateHEPRequest::create('/api/hep/generate', 'POST', [
            'diagnosis_id' => $diagA->id,
            'patient_id' => $patientB->id,
        ]);
        $genReq->setUserResolver(fn () => $doctorUserA);
        $this->assertTrue($genReq->authorize());
        $v = Validator::make($genReq->all(), $genReq->rules());
        $genReq->withValidator($v);
        $this->assertTrue($v->fails());
        $this->assertTrue($v->errors()->has('patient_id'));

        $assignReq = ManageHEPAssignmentRequest::create('/api/hep/assignments', 'POST', [
            'hep_program_id' => $progA->id,
            'patient_id' => $patientB->id,
        ]);
        $assignReq->setUserResolver(fn () => $doctorUserA);
        $this->assertTrue($assignReq->authorize());

        // HEPAnalyticsController blocks cross-hospital & unrelated patient export
        $this->actingAs($doctorUserA, 'sanctum')
            ->getJson("/api/hep/analytics/clinical-effectiveness?hospital_id={$hospitalB->id}")
            ->assertStatus(403);
        $this->actingAs($doctorUserA, 'sanctum')
            ->postJson("/api/hep/export/insurance/{$patientB->id}", ['format' => 'json'])
            ->assertStatus(403);
    }

    public function test_compliance_ssrf_hmac_and_rbac(): void
    {
        $this->withoutMiddleware(AnalyticsAccess::class);

        $admin = User::factory()->create(['role' => 'admin']);
        [$doctorUser] = $this->makeDoctor();

        // Doctor blocked from compliance management endpoints
        $this->actingAs($doctorUser, 'sanctum')
            ->getJson('/api/analytics/compliance/webhooks')
            ->assertStatus(403);

        // SSRF URLs blocked on both webhook registration and SOAP client registration
        foreach ([
            'http://127.0.0.1/admin',
            'http://169.254.169.254/latest/meta-data/',
            'http://localhost:8080/internal',
            'file:///etc/passwd',
            'http://10.0.0.1/secret',
        ] as $unsafeUrl) {
            $this->actingAs($admin, 'sanctum')
                ->postJson('/api/analytics/compliance/webhooks/register', [
                    'webhook_name' => 'bad',
                    'url' => $unsafeUrl,
                    'secret' => str_repeat('s', 20),
                ])
                ->assertStatus(422);

            $this->actingAs($admin, 'sanctum')
                ->postJson('/api/analytics/compliance/soap/register-client', [
                    'client_name' => 'bad_soap',
                    'endpoint' => $unsafeUrl,
                ])
                ->assertStatus(422);
        }

        // Incoming webhook verifies raw body HMAC and rejects unknown/invalid with 401
        $service = new ComplianceWebhookService();
        $secret = str_repeat('k', 24);
        $service->registerWebhook('ext_partner', [
            'url' => 'https://93.184.216.34/hook',
            'secret' => $secret,
            'source' => 'partner-1',
        ]);

        $rawBody = '{ "event_type": "unknown_test",  "id": 1 }';
        $validSig = hash_hmac('sha256', $rawBody, $secret);
        $invalidRes = $service->processIncomingWebhook(json_decode($rawBody, true), 'invalid-sig', 'partner-1', $rawBody);
        $this->assertFalse($invalidRes['success']);
        $this->assertSame('Invalid signature', $invalidRes['error']);

        $validRes = $service->processIncomingWebhook(json_decode($rawBody, true), $validSig, 'partner-1', $rawBody);
        $this->assertNotSame('Invalid signature', $validRes['error'] ?? null);

        // Unknown source on HTTP endpoint returns 401 (never 200)
        $this->postJson('/api/compliance/webhooks/incoming', ['event_type' => 'ping'], [
            'X-Webhook-Signature' => 'deadbeef',
            'X-Webhook-Source' => 'unknown-source',
        ])->assertStatus(401);
    }
}
