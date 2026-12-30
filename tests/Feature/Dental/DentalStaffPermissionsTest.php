<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
