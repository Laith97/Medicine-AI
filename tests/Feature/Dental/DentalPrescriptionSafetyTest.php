<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\User;
use App\Services\DrugInteractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
        ->and($prescription->drug_interaction_validated_at)->not->toBeNull();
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
        ->and($prescription->drug_interaction_validated_at)->not->toBeNull();
});

it('fails open when the interaction service throws', function () {
    $this->mock(DrugInteractionService::class)
        ->shouldReceive('validatePrescription')
        ->once()
        ->andThrow(new RuntimeException('interaction service down'));

    $this->actingAs($this->doctorUser)
        ->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
            'medication_name' => 'Paracetamol',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Prescription::count())->toBe(1);
});
