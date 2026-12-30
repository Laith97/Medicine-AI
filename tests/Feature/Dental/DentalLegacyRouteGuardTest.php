<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Guard Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
    $this->clinicAdmin = User::factory()->create([
        'role' => 'hospital_admin',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
});

it('redirects dental staff from legacy workspaces to the dental workspace', function () {
    $this->actingAs($this->doctorUser);

    $this->get('/doctor/appointments')->assertRedirect(route('dental.today'));
    $this->get('/doctor/availability')->assertRedirect(route('dental.today'));
    $this->get('/ai/ambient-listening')->assertRedirect(route('dental.today'));
    $this->get('/sub-users')->assertRedirect(route('dental.today'));
    $this->get('/appointments')->assertRedirect(route('dental.today'));
    $this->get('/notifications')->assertRedirect(route('dental.notifications.index'));
    $this->get('/settings')->assertRedirect(route('dental.profile.edit'));

    $this->actingAs($this->clinicAdmin);
    $this->get('/hospital-admin/doctors')->assertRedirect(route('dental.today'));
});

it('returns 403 json when dental staff call legacy endpoints via xhr', function () {
    $this->actingAs($this->doctorUser)
        ->getJson('/notifications/dropdown')
        ->assertStatus(403)
        ->assertJson(['success' => false]);
});

it('keeps legacy workspaces available for non-dental doctors', function () {
    $hospital = Hospital::factory()->create(['clinic_type' => 'general']);
    $legacyDoctor = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $hospital->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $legacyDoctor->id, 'is_active' => true]);

    $this->actingAs($legacyDoctor)
        ->get(route('doctor.availability.index'))
        ->assertOk();
});

it('keeps dental workspace, profile and notifications reachable for dental staff', function () {
    $this->actingAs($this->doctorUser);

    $this->get(route('dental.today'))->assertOk();
    $this->get(route('dental.notifications.index'))->assertOk();
    $this->get(route('dental.profile.edit'))->assertOk();
    $this->get(route('dental.patients.index'))->assertOk();
});
