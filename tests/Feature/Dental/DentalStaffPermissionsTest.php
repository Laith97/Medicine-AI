<?php

use App\Livewire\Dental\FinanceAndLabs;
use App\Models\Dental\DentalInstallment;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeDentalReceptionist(Hospital $clinic, User $owner, array $overrides = []): User
{
    $user = User::create(array_merge([
        'name' => 'Front Desk',
        'email' => 'frontdesk.'.uniqid().'@medcura.test',
        'phone' => '+15550007777',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'is_active' => true,
        'email_verified_at' => now(),
    ], $overrides));

    // is_active is intentionally not mass-assignable on User.
    $user->is_active = $overrides['is_active'] ?? true;
    $user->save();

    return $user;
}

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Perms Dental']);
    $this->owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->owner->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->owner->id,
    ]);
    $this->receptionist = makeDentalReceptionist($this->clinic, $this->owner);
});

it('lets a receptionist log in and work front-desk dental routes', function () {
    $this->post('/login', [
        'email' => $this->receptionist->email,
        'password' => 'Password123!',
    ])->assertRedirect('/dental/today');

    Auth::guard('web')->logout();
    Auth::shouldUse('web');
    $this->actingAs($this->receptionist);

    $routes = [
        route('dental.today'),
        route('dental.patients.index'),
        route('dental.patients.show', $this->patient),
        route('dental.appointments.index'),
        route('dental.finance.index'),
        route('dental.availability.index'),
        route('dental.messages.index'),
        route('dental.notifications.index'),
        route('dental.profile.edit'),
    ];

    foreach ($routes as $url) {
        $this->get($url)->assertOk();
    }
});

it('denies clinical, settings, schedule-write and staff features to receptionists', function () {
    $this->actingAs($this->receptionist);

    $this->get(route('dental.chart.index'))->assertForbidden();
    $this->get(route('dental.notes.index'))->assertForbidden();
    $this->get(route('dental.prescriptions.index'))->assertForbidden();
    $this->get(route('dental.procedures.index'))->assertForbidden();

    $this->post(route('dental.availability.store'), [
        'day_of_week' => 'monday',
        'start_time' => '09:00',
        'end_time' => '12:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertForbidden();

    $this->put(route('dental.appointment-settings.update'), [
        'auto_approve_appointments' => '1',
    ])->assertForbidden();

    $this->get(route('dental.patients.show', $this->patient))
        ->assertOk()
        ->assertDontSee(route('dental.chart.show', $this->patient), false);
});

it('keeps full clinical and settings access for the clinic owner', function () {
    $this->actingAs($this->owner);

    $this->get(route('dental.chart.index'))->assertOk();
    $this->get(route('dental.notes.index'))->assertOk();
    $this->get(route('dental.prescriptions.index'))->assertOk();
    $this->get(route('dental.procedures.index'))->assertOk();

    $this->post(route('dental.availability.store'), [
        'day_of_week' => 'monday',
        'start_time' => '09:00',
        'end_time' => '12:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();
});

it('blocks inactive and orphaned sub-users cleanly', function () {
    $inactive = makeDentalReceptionist($this->clinic, $this->owner, ['is_active' => false]);
    $this->actingAs($inactive)->get(route('dental.today'))->assertForbidden();

    $orphan = User::create([
        'name' => 'Orphan Staff',
        'email' => 'orphan.'.uniqid().'@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'is_sub_user' => true,
        'sub_user_role' => 'receptionist',
        'hospital_id' => null,
        'parent_user_id' => null,
        'is_active' => true,
    ]);
    $this->actingAs($orphan)->get(route('dental.today'))->assertForbidden();
});

it('ignores clinical field updates from receptionists while allowing owners to update them', function () {
    PatientData::create([
        'name' => $this->patient->name,
        'age' => 30,
        'gender' => 'male',
        'user_id' => $this->owner->id,
        'assigned_patient_id' => $this->patient->id,
        'allergies' => ['Penicillin'],
        'past_medical_history' => 'Asthma',
    ]);

    $this->actingAs($this->receptionist)->put(route('dental.patients.update', $this->patient), [
        'name' => 'Updated By Desk',
        'phone' => '+15550000001',
        'allergies' => '',
        'past_medical_history' => 'Tampered',
        'medication_history' => 'Tampered',
    ])->assertRedirect();

    $patientData = PatientData::where('assigned_patient_id', $this->patient->id)->latest('id')->firstOrFail();
    expect($this->patient->fresh()->name)->toBe('Updated By Desk')
        ->and($patientData->allergies)->toBe(['Penicillin'])
        ->and($patientData->past_medical_history)->toBe('Asthma')
        ->and($patientData->medication_history)->toBeNull();

    $this->actingAs($this->owner)->put(route('dental.patients.update', $this->patient), [
        'name' => 'Updated By Owner',
        'allergies' => 'Ibuprofen',
        'past_medical_history' => 'Hypertension',
        'medication_history' => 'Amlodipine',
    ])->assertRedirect();

    $patientData->refresh();
    expect($this->patient->fresh()->name)->toBe('Updated By Owner')
        ->and($patientData->allergies)->toBe(['Ibuprofen'])
        ->and($patientData->past_medical_history)->toBe('Hypertension');
});

it('denies ungated workspace routes and Livewire actions to restricted sub-users', function () {
    $assistant = makeDentalReceptionist($this->clinic, $this->owner, [
        'sub_user_role' => 'assistant',
        'email' => 'assistant.'.uniqid().'@medcura.test',
    ]);

    $this->actingAs($assistant);

    foreach ([
        route('dental.today'),
        route('dental.patients.index'),
        route('dental.patients.show', $this->patient),
        route('dental.appointments.index'),
        route('dental.finance.index'),
        route('dental.availability.index'),
        route('dental.messages.index'),
    ] as $url) {
        $this->get($url)->assertForbidden();
    }

    $this->post(route('dental.messages.sms'), [
        'phone' => '+15550000002',
        'message' => 'Hello',
    ])->assertForbidden();

    $this->get(route('dental.notifications.index'))->assertOk();
    $this->get(route('dental.profile.edit'))->assertOk();

    Livewire::actingAs($assistant)
        ->test(FinanceAndLabs::class)
        ->assertForbidden();
});

it('blocks deactivated staff on profile, password and Livewire actions', function () {
    $inactive = makeDentalReceptionist($this->clinic, $this->owner, [
        'is_active' => false,
        'email' => 'inactive.'.uniqid().'@medcura.test',
    ]);

    $this->actingAs($inactive)->get('/profile')->assertForbidden();
    $this->actingAs($inactive)->patch('/profile', ['name' => 'Tampered'])->assertForbidden();
    $this->actingAs($inactive)->put('/password', [
        'current_password' => 'Password123!',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertForbidden();

    Livewire::actingAs($inactive)
        ->test(FinanceAndLabs::class)
        ->assertForbidden();

    expect(DentalInstallment::count())->toBe(0);
});
