<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\User;
use App\Services\DrugInteractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Safety Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->doctorUser->id,
    ]);
    PatientData::create([
        'name' => $this->patient->name,
        'age' => 32,
        'gender' => 'male',
        'user_id' => $this->doctorUser->id,
        'assigned_patient_id' => $this->patient->id,
        'allergies' => ['Penicillin'],
    ]);
});

function dentalPrescriptionPayload(User $patient, array $overrides = []): array
{
    return array_merge([
        'patient_id' => $patient->id,
        'medication_name' => 'Amoxicillin',
        'dosage' => '500mg',
        'frequency' => 'TID',
        'duration' => '7 days',
        'quantity' => 21,
        'refills' => 0,
        'route' => 'oral',
        'form' => 'capsule',
        'instructions' => 'After food',
        'indication' => 'Dental infection',
    ], $overrides);
}

it('blocks unsafe dental prescriptions until the owner explicitly overrides', function () {
    $this->actingAs($this->doctorUser);

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient))
        ->assertSessionHasErrors('medication_name');

    expect(Prescription::count())->toBe(0);
    expect(session('drug_interaction_result.errors'))->not->toBeEmpty();

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'force_prescription' => '1',
    ]))->assertRedirect()->assertSessionHasNoErrors();

    $prescription = Prescription::firstOrFail();
    expect($prescription->force_override)->toBeTrue()
        ->and($prescription->drug_interaction_errors)->not->toBeEmpty()
        ->and($prescription->drug_interaction_validated_at)->not->toBeNull()
        ->and($prescription->drug_interaction_status)->toBe(Prescription::INTERACTION_STATUS_VALIDATED);
});

it('saves safe dental prescriptions without override', function () {
    $safePatient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->doctorUser->id,
    ]);

    $this->actingAs($this->doctorUser)
        ->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($safePatient, [
            'medication_name' => 'Paracetamol',
            'dosage' => '1g',
            'indication' => 'Pain',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $prescription = Prescription::firstOrFail();
    expect($prescription->force_override)->toBeFalse()
        ->and($prescription->drug_interaction_errors)->toBeEmpty()
        ->and($prescription->drug_interaction_validated_at)->not->toBeNull()
        ->and($prescription->drug_interaction_status)->toBe(Prescription::INTERACTION_STATUS_VALIDATED);
});

it('records force_override only when validation actually blocked the prescription', function () {
    $this->actingAs($this->doctorUser)
        ->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
            'medication_name' => 'Paracetamol',
            'dosage' => '1g',
            'force_prescription' => '1',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $prescription = Prescription::firstOrFail();
    expect($prescription->force_override)->toBeFalse()
        ->and($prescription->drug_interaction_validated_at)->not->toBeNull()
        ->and($prescription->drug_interaction_status)->toBe(Prescription::INTERACTION_STATUS_VALIDATED);
});

it('fails closed when the interaction service throws and records a failed validation when overridden', function () {
    $this->mock(DrugInteractionService::class)
        ->shouldReceive('validatePrescription')
        ->twice()
        ->andThrow(new RuntimeException('interaction service down'));

    $this->actingAs($this->doctorUser);

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'medication_name' => 'Paracetamol',
        'dosage' => '1g',
    ]))->assertSessionHasErrors('medication_name');

    expect(Prescription::count())->toBe(0);

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'medication_name' => 'Paracetamol',
        'dosage' => '1g',
        'force_prescription' => '1',
    ]))->assertRedirect()->assertSessionHasNoErrors();

    $prescription = Prescription::firstOrFail();
    expect($prescription->force_override)->toBeTrue()
        ->and($prescription->drug_interaction_validated_at)->toBeNull()
        ->and($prescription->drug_interaction_status)->toBe(Prescription::INTERACTION_STATUS_FAILED)
        ->and($prescription->drug_interaction_errors)->not->toBeEmpty()
        ->and($prescription->drug_interaction_severity)->toBe('high');
});

it('validates follow-up prescriptions against active medications and allergies', function () {
    Prescription::create([
        'appointment_id' => null,
        'doctor_id' => $this->doctorUser->id,
        'patient_id' => $this->patient->id,
        'medication_name' => 'Warfarin',
        'dosage' => '5mg',
        'frequency' => 'OD',
        'duration' => '7 days',
    ]);

    $this->actingAs($this->doctorUser);

    // Allergic to Penicillin -> Amoxicillin blocked (previously failed open due to bad preload SQL).
    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient))
        ->assertSessionHasErrors('medication_name');

    // Severe interaction with active Warfarin -> Amiodarone blocked.
    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'medication_name' => 'Amiodarone',
        'dosage' => '200mg',
    ]))->assertSessionHasErrors('medication_name');

    expect(Prescription::count())->toBe(1);
});

it('checks contraindications against diagnosis_text', function () {
    $this->actingAs($this->doctorUser);

    $this->post(route('dental.diagnoses.store'), [
        'patient_id' => $this->patient->id,
        'diagnosis_text' => 'Pregnancy',
        'severity' => 'low',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'medication_name' => 'Methotrexate',
        'dosage' => '10mg',
        'frequency' => 'weekly',
    ]))->assertSessionHasErrors('medication_name');

    expect(Prescription::count())->toBe(0);
});

it('serializes prescription validation and creation per patient with a row lock', function () {
    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = strtolower($query->sql);
    });

    $this->actingAs($this->doctorUser)
        ->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
            'medication_name' => 'Paracetamol',
            'dosage' => '1g',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Prescription::count())->toBe(1)
        ->and(implode("\n", $queries))->toContain('for update');
});
