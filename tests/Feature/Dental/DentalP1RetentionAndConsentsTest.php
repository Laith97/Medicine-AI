<?php

use App\Enums\Dental\DentalStaffRole;
use App\Models\Appointment;
use App\Models\Dental\DentalConsentForm;
use App\Models\Dental\DentalMedicalHistory;
use App\Models\Dental\DentalRecallLog;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\User;
use App\Services\Dental\DentalChartPayloadService;
use App\Services\Dental\DentalReminderService;
use App\Services\SmsService;
use App\Support\DentalClinicContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeRetentionClinic(string $name = 'Retention Dental', array $overrides = []): array
{
    $clinic = Hospital::factory()->dental()->create(array_merge([
        'name' => $name,
        'recall_interval_months' => 6,
        'auto_reminders_enabled' => true,
    ], $overrides));
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $doctor = Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);

    return [$clinic, $owner, $doctor];
}

it('manages digital informed consent signing, PDF streaming, revocation, and clinic isolation', function () {
    [$clinic, $owner] = makeRetentionClinic('Consent Dental');
    [$otherClinic, $otherOwner] = makeRetentionClinic('Other Consent Dental');
    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    // Create consent
    $this->actingAs($owner)->post(route('dental.consents.store', $patient), [
        'template_key' => 'implant',
        'title' => 'Dental Implant Consent',
        'body' => 'I understand the risks and benefits of dental implant placement.',
        'locale' => 'en',
    ])->assertRedirect();

    $consent = DentalConsentForm::forClinic($clinic)->firstOrFail();
    expect($consent->status)->toBe(DentalConsentForm::STATUS_PENDING);

    // Other clinic cannot view or sign
    $this->actingAs($otherOwner)->get(route('dental.consents.show', $consent))->assertForbidden();
    $this->actingAs($otherOwner)->post(route('dental.consents.sign', $consent), [
        'signer_name' => 'Attacker',
        'signer_relationship' => 'self',
        'signature_data' => 'data:image/png;base64,AAAA',
    ])->assertForbidden();

    // Reject invalid non-PNG signature
    $this->actingAs($owner)->post(route('dental.consents.sign', $consent), [
        'signer_name' => $patient->name,
        'signer_relationship' => 'self',
        'signature_data' => 'javascript:alert(1)',
    ])->assertSessionHasErrors('signature_data');

    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    $this->actingAs($owner)->post(route('dental.consents.sign', $consent), [
        'signer_name' => $patient->name,
        'signer_relationship' => 'self',
        'signature_data' => $tinyPng,
    ])->assertRedirect(route('dental.consents.show', $consent));

    $consent->refresh();
    expect($consent->status)->toBe(DentalConsentForm::STATUS_SIGNED)
        ->and($consent->signed_at)->not->toBeNull()
        ->and($consent->signature_data)->toBe($tinyPng);

    // Double signing is rejected
    $this->actingAs($owner)->post(route('dental.consents.sign', $consent), [
        'signer_name' => 'Someone Else',
        'signer_relationship' => 'representative',
        'signature_data' => $tinyPng,
    ])->assertRedirect()->assertSessionHas('dental_error');
    expect($consent->fresh()->signer_name)->toBe($patient->name);

    // PDF streams properly
    $pdfResponse = $this->actingAs($owner)->get(route('dental.consents.pdf', $consent));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');

    // Revoke
    $this->actingAs($owner)->post(route('dental.consents.revoke', $consent))->assertRedirect();
    expect($consent->fresh()->status)->toBe(DentalConsentForm::STATUS_REVOKED);
});

it('saves structured medical red flags, syncs allergies, enforces permissions, and surfaces alerts', function () {
    [$clinic, $owner] = makeRetentionClinic('Medical Intake Dental');
    $receptionist = User::create([
        'name' => 'Desk User',
        'email' => 'desk.intake@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => DentalStaffRole::Receptionist->value,
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $receptionist->is_active = true;
    $receptionist->save();

    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    // Receptionist cannot update medical history
    $this->actingAs($receptionist)->put(route('dental.patients.medical-history.update', $patient), [
        'conditions' => ['anticoagulants'],
    ])->assertForbidden();

    // Owner updates structured medical intake
    $this->actingAs($owner)->put(route('dental.patients.medical-history.update', $patient), [
        'conditions' => ['penicillin_allergy', 'anticoagulants', 'diabetes'],
        'allergies_text' => 'Sulfa',
        'current_medications' => 'Warfarin 5mg',
        'emergency_contact_name' => 'Jane Doe',
        'emergency_contact_phone' => '+15559998888',
        'physician_name' => 'Dr. Smith',
        'notes' => 'Consult cardiologist before extractions.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $history = DentalMedicalHistory::forClinic($clinic)->where('patient_id', $patient->id)->firstOrFail();
    expect($history->activeFlags())->toEqualCanonicalizing(['penicillin_allergy', 'anticoagulants', 'diabetes'])
        ->and($history->highRiskFlags())->toEqualCanonicalizing(['penicillin_allergy', 'anticoagulants'])
        ->and($history->reviewed_at)->not->toBeNull();

    $patientData = PatientData::where('assigned_patient_id', $patient->id)->latest('id')->firstOrFail();
    expect($patientData->allergies)->toContain('Sulfa')
        ->and($patientData->allergies)->toContain('Penicillin');

    // Surfaced on patient profile, chart payload, and Rx PDF
    $this->actingAs($owner)->get(route('dental.patients.show', $patient))
        ->assertOk()
        ->assertSee('Warfarin 5mg')
        ->assertSee(__('dental.medical_intake.conditions.anticoagulants'));

    $payload = app(DentalChartPayloadService::class)->buildChartPayload(
        $clinic,
        $patient,
        new DentalClinicContext($clinic),
        $owner
    );
    expect($payload['patient']['medical_red_flags'])->toContain('anticoagulants');

    $rx = Prescription::create([
        'doctor_id' => $owner->id,
        'patient_id' => $patient->id,
        'medication_name' => 'Clindamycin',
        'dosage' => '300mg',
        'frequency' => 'TID',
        'duration' => '7 days',
    ]);
    $this->actingAs($owner)->get(route('dental.prescriptions.print', $rx))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('builds 6-month recall queue and runs idempotent automated 24h appointment reminders', function () {
    [$clinic, $owner, $doctor] = makeRetentionClinic('Recall Dental');
    [$disabledClinic, $disabledOwner, $disabledDoctor] = makeRetentionClinic('No Reminder Dental', [
        'auto_reminders_enabled' => false,
    ]);

    $overduePatient = User::factory()->create([
        'name' => 'Overdue Patient',
        'phone' => '+15550001111',
        'role' => 'patient',
        'hospital_id' => $clinic->id,
    ]);
    $bookedPatient = User::factory()->create([
        'name' => 'Already Booked Patient',
        'phone' => '+15550002222',
        'role' => 'patient',
        'hospital_id' => $clinic->id,
    ]);
    $recentPatient = User::factory()->create([
        'name' => 'Recent Visit Patient',
        'phone' => '+15550003333',
        'role' => 'patient',
        'hospital_id' => $clinic->id,
    ]);
    $disabledPatient = User::factory()->create([
        'name' => 'Disabled Clinic Patient',
        'phone' => '+15550004444',
        'role' => 'patient',
        'hospital_id' => $disabledClinic->id,
    ]);

    // Completed 7 months ago -> DUE
    Appointment::factory()->create([
        'doctor_id' => $doctor->id,
        'patient_id' => $overduePatient->id,
        'appointment_date' => now()->subMonths(7),
        'status' => 'completed',
    ]);

    // Completed 8 months ago BUT has upcoming appointment in 5 hours -> NOT due for recall, DUE for 24h reminder
    Appointment::factory()->create([
        'doctor_id' => $doctor->id,
        'patient_id' => $bookedPatient->id,
        'appointment_date' => now()->subMonths(8),
        'status' => 'completed',
    ]);
    $upcoming = Appointment::factory()->create([
        'doctor_id' => $doctor->id,
        'patient_id' => $bookedPatient->id,
        'appointment_date' => now()->addHours(5),
        'status' => 'confirmed',
        'reminder_sent' => false,
    ]);

    // Completed 2 months ago -> NOT due
    Appointment::factory()->create([
        'doctor_id' => $doctor->id,
        'patient_id' => $recentPatient->id,
        'appointment_date' => now()->subMonths(2),
        'status' => 'completed',
    ]);

    // Upcoming appointment in disabled clinic -> MUST be skipped
    Appointment::factory()->create([
        'doctor_id' => $disabledDoctor->id,
        'patient_id' => $disabledPatient->id,
        'appointment_date' => now()->addHours(6),
        'status' => 'confirmed',
        'reminder_sent' => false,
    ]);

    $due = app(DentalReminderService::class)->dueRecalls($clinic);
    expect($due->pluck('patient.id')->all())->toBe([$overduePatient->id]);

    $this->actingAs($owner)->get(route('dental.recalls.index'))
        ->assertOk()
        ->assertSee('Overdue Patient')
        ->assertDontSee('Recent Visit Patient');

    // Mock SmsService to verify exact sends + idempotency
    $smsMock = Mockery::mock(SmsService::class);
    $smsMock->shouldReceive('send')
        ->once()
        ->andReturn(['success' => true, 'message' => 'OK']);
    app()->instance(SmsService::class, $smsMock);

    $this->artisan('dental:send-reminders')->assertSuccessful();

    expect($upcoming->fresh()->reminder_sent)->toBeTrue()
        ->and(DentalRecallLog::where('appointment_id', $upcoming->id)->count())->toBe(1);

    // Running a second time sends zero duplicate SMS
    $this->artisan('dental:send-reminders')->assertSuccessful();
    expect(DentalRecallLog::where('reminder_type', DentalRecallLog::TYPE_APPOINTMENT_24H)->count())->toBe(1);

    // Manual outreach log
    $this->actingAs($owner)->post(route('dental.recalls.log', $overduePatient), [
        'channel' => 'phone',
        'status' => 'booked',
        'notes' => 'Scheduled next Tuesday',
    ])->assertRedirect();

    expect(DentalRecallLog::forClinic($clinic)
        ->where('patient_id', $overduePatient->id)
        ->where('status', 'booked')
        ->exists())->toBeTrue();
});
