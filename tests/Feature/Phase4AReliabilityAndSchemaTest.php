<?php

namespace Tests\Feature;

use App\Jobs\GenerateHEPProgram;
use App\Mail\AppointmentBookedMail;
use App\Models\Appointment;
use App\Models\Claim;
use App\Models\ComplianceEvent;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\HepProgram;
use App\Models\Hospital;
use App\Models\InsuranceProvider;
use App\Models\Payer;
use App\Models\PatientData;
use App\Models\PatientInsurance;
use App\Models\RuleApplication;
use App\Models\Specialty;
use App\Models\User;
use App\Services\AIWritingAssistantService;
use App\Services\ClaimSubmissionService;
use App\Services\ComplianceAuditTrailService;
use App\Services\ComplianceDataExportService;
use App\Services\ComplianceMonitoringService;
use App\Services\HEPGenerator;
use App\Services\TemplateAutofillService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4AReliabilityAndSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function makeHospital(string $suffix): Hospital
    {
        return Hospital::create([
            'name' => 'Hospital ' . $suffix,
            'email' => strtolower($suffix) . '-' . uniqid() . '@test.local',
            'is_active' => true,
        ]);
    }

    private function makeDoctorUser(Hospital $hospital): array
    {
        $specialty = Specialty::firstOrCreate(
            ['slug' => 'internal-4a'],
            ['name' => 'Internal Medicine 4A', 'is_active' => true]
        );
        $user = User::factory()->create([
            'role' => 'doctor',
            'hospital_id' => $hospital->id,
            'is_active' => true,
        ]);
        $doctor = Doctor::create([
            'user_id' => $user->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-4A-' . uniqid(),
            'years_of_experience' => 5,
            'consultation_fee' => 150,
            'is_active' => true,
        ]);

        return [$user, $doctor];
    }

    public function test_schema_columns_and_duplicate_controller_removed(): void
    {
        $this->assertTrue(Schema::hasColumn('claims', 'hospital_id'));
        $this->assertTrue(Schema::hasColumn('patient_insurances', 'card_path'));
        $this->assertFileDoesNotExist(app_path('Http/Controllers/VoiceAssistantController_fixed.php'));
    }

    public function test_claim_auto_populates_hospital_id_and_controller_enforces_scoping(): void
    {
        $hospitalA = $this->makeHospital('A4a');
        $hospitalB = $this->makeHospital('B4a');
        $adminA = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalA->id, 'is_active' => true]);
        [$doctorA] = $this->makeDoctorUser($hospitalA);
        [$doctorB] = $this->makeDoctorUser($hospitalB);
        $patient = User::factory()->create(['role' => 'patient']);

        $claimA = Claim::create([
            'doctor_id' => $doctorA->id,
            'patient_id' => $patient->id,
            'claim_status' => 'pending',
            'expected_amount' => 250.00,
        ]);
        $claimB = Claim::create([
            'doctor_id' => $doctorB->id,
            'patient_id' => $patient->id,
            'claim_status' => 'approved',
            'expected_amount' => 400.00,
        ]);

        $this->assertSame($hospitalA->id, $claimA->fresh()->hospital_id);
        $this->assertSame($hospitalB->id, $claimB->fresh()->hospital_id);

        // Index works against claim_status and does not leak hospital B claims
        $response = $this->actingAs($adminA)->get('/hospital-admin/claims');
        $response->assertStatus(200);
        $response->assertViewHas('totalClaims', 1);
        $response->assertViewHas('pendingClaims', 1);
        $response->assertViewHas('approvedClaims', 0);

        // Cross-hospital show/destroy blocked
        $this->actingAs($adminA)->get("/hospital-admin/claims/{$claimB->id}")->assertStatus(403);
        $this->actingAs($adminA)->delete("/hospital-admin/claims/{$claimB->id}")->assertStatus(403);
        $this->assertDatabaseHas('claims', ['id' => $claimB->id]);

        // Own hospital destroy succeeds
        $this->actingAs($adminA)->delete("/hospital-admin/claims/{$claimA->id}")->assertRedirect();
        $this->assertDatabaseMissing('claims', ['id' => $claimA->id]);
    }

    public function test_patient_insurance_persists_card_path_on_private_local_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $hospital = $this->makeHospital('Ins4a');
        [$doctorUser] = $this->makeDoctorUser($hospital);
        $patient = User::factory()->create(['role' => 'patient', 'primary_doctor_id' => $doctorUser->id]);
        $patientData = PatientData::create([
            'user_id' => $doctorUser->id,
            'assigned_patient_id' => $patient->id,
            'name' => $patient->name,
            'age' => 32,
            'gender' => 'female',
        ]);
        $provider = InsuranceProvider::create([
            'name' => 'Test Insurer 4A ' . uniqid(),
            'code' => 'TI' . rand(100, 999),
            'is_active' => true,
        ]);

        $response = $this->actingAs($doctorUser, 'sanctum')->post('/api/patient-insurance', [
            'patient_id' => $patientData->id,
            'insurance_provider_id' => $provider->id,
            'policy_number' => 'POL-4A-9988',
            'member_id' => 'MEM-4A-7766',
            'effective_date' => now()->toDateString(),
            'expiration_date' => now()->addYear()->toDateString(),
            'insurance_card' => UploadedFile::fake()->create('card.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201);
        $cardPath = $response->json('insurance.card_path');
        $this->assertNotEmpty($cardPath);
        Storage::disk('local')->assertExists($cardPath);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_hep_job_dispatch_compliance_doc_and_no_carbon_mutation(): void
    {
        Queue::fake();

        $hospital = $this->makeHospital('Hep4a');
        [$doctorUser, $doctor] = $this->makeDoctorUser($hospital);
        $patient = User::factory()->create(['role' => 'patient']);
        $originalCreatedAt = Carbon::parse('2026-06-15 10:00:00');
        $diagnosis = Diagnosis::create([
            'doctor_id' => $doctorUser->id,
            'patient_id' => $patient->id,
            'diagnosis_text' => 'Lumbar strain',
            'type' => 'manual',
        ]);
        $diagnosis->created_at = $originalCreatedAt->copy();
        $diagnosis->saveQuietly();

        $program = HepProgram::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'diagnosis_id' => $diagnosis->id,
            'title' => 'Back Rehab 4A',
            'description' => 'Structured lumbar stabilization program',
            'status' => 'active',
            'duration_weeks' => 6,
            'frequency_per_week' => 3,
        ]);

        GenerateHEPProgram::dispatch($diagnosis, $patient, $doctorUser, []);
        Queue::assertPushed(GenerateHEPProgram::class);

        $hepGenerator = app(HEPGenerator::class);
        $doc = $hepGenerator->generateComplianceDocument($program);
        $this->assertSame('hep_compliance_summary', $doc['document_type']);
        $this->assertSame($program->id, $doc['program_id']);
        $this->assertArrayHasKey('adherence_summary', $doc);
        $this->assertTrue($doc['hipaa_attestation']['phi_minimized']);

        // Verify findAppointmentForDiagnosis does not mutate $diagnosis->created_at
        $ref = new \ReflectionMethod($hepGenerator, 'findAppointmentForDiagnosis');
        $ref->setAccessible(true);
        $ref->invoke($hepGenerator, $diagnosis, $patient, $doctorUser);
        $this->assertSame($originalCreatedAt->toIso8601String(), $diagnosis->created_at->toIso8601String());
    }

    public function test_missing_mail_monitoring_and_retryable_exception_fixes(): void
    {
        $hospital = $this->makeHospital('Mail4a');
        [, $doctor] = $this->makeDoctorUser($hospital);
        $patient = User::factory()->create(['role' => 'patient']);
        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->addDay(),
            'appointment_end' => now()->addDay()->addMinutes(30),
            'status' => 'confirmed',
            'appointment_type' => 'in_person',
            'reason' => 'Follow-up',
            'fee' => 100,
        ]);

        $mail = new AppointmentBookedMail($appointment);
        $this->assertStringContainsString('New Appointment Booked', $mail->envelope()->subject);
        $this->assertSame('emails.appointment-confirmation', $mail->content()->view);

        $monitoring = app(ComplianceMonitoringService::class);
        $document = new Document(['title' => 'Test Doc']);
        $document->id = 999;
        $version = new DocumentVersion(['version_number' => 1]);
        $version->id = 1001;
        $result = $monitoring->monitorDocumentVersioning($document, $version);
        $this->assertArrayHasKey('total_rules_evaluated', $result);

        $submissionService = app(ClaimSubmissionService::class);
        $ref = new \ReflectionMethod($submissionService, 'isRetryableException');
        $ref->setAccessible(true);
        $this->assertTrue($ref->invoke($submissionService, new ConnectionException('timed out')));
        $this->assertFalse($ref->invoke($submissionService, new \RuntimeException('fatal logic error')));
    }

    public function test_native_csv_exports_and_hipaa_compliant_sql_filter(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // Test ComplianceDataExportService CSV export and hipaa_compliant SQL filter
        $exportService = app(ComplianceDataExportService::class);
        $compliantPath = $exportService->export(
            'csv',
            now()->subDay(),
            now()->addDay(),
            null,
            ['hipaa_compliant' => 'true']
        );
        $this->assertTrue(Storage::exists($compliantPath));
        $csvContent = Storage::get($compliantPath);
        $this->assertStringContainsString('Application ID', $csvContent);

        // Ensure hipaa_compliant=false also runs valid SQL without 'not null'/'null' string bug
        $nonCompliantPath = $exportService->export(
            'csv',
            now()->subDay(),
            now()->addDay(),
            null,
            ['hipaa_compliant' => 'false']
        );
        $this->assertTrue(Storage::exists($nonCompliantPath));

        // Test ComplianceAuditTrailService CSV export via native fputcsv
        if (Schema::hasTable('compliance_events')) {
            $auditService = app(ComplianceAuditTrailService::class);
            $auditPath = $auditService->exportComplianceAuditTrail(now()->subDay(), now()->addDay());
            $this->assertTrue(Storage::exists($auditPath));
            $this->assertStringContainsString('Event ID', Storage::get($auditPath));
        }
    }

    public function test_patient_user_type_compatibility_in_document_services(): void
    {
        $patient = User::factory()->create([
            'role' => 'patient',
            'name' => 'Sara Ali',
            'date_of_birth' => '1990-05-10',
            'gender' => 'female',
        ]);

        // Verify AIWritingAssistantService::validatePatientDataUsage accepts User without false positive
        $aiAssistant = app(AIWritingAssistantService::class);
        $refAi = new \ReflectionMethod($aiAssistant, 'validatePatientDataUsage');
        $refAi->setAccessible(true);
        $aiCheck = $refAi->invoke($aiAssistant, 'General clinical note without identifiers.', $patient);
        $this->assertTrue($aiCheck['is_compliant']);

        // Verify TemplateAutofillService::extractPatientInfo handles User name + DOB cleanly
        $autofill = app(TemplateAutofillService::class);
        $refFill = new \ReflectionMethod($autofill, 'extractPatientInfo');
        $refFill->setAccessible(true);
        $info = $refFill->invoke($autofill, $patient);
        $this->assertSame('Sara', $info['first_name']);
        $this->assertSame('Ali', $info['last_name']);
        $this->assertSame('Sara Ali', $info['full_name']);
        $this->assertSame('1990-05-10', $info['date_of_birth']);
    }
}
