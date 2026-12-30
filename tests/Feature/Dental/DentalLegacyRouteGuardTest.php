<?php

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Guard Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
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

it('blocks unlisted legacy web routes and stateful API routes for dental staff', function () {
    $receptionist = User::create([
        'name' => 'Guard Reception',
        'email' => 'guard.reception@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'parent_user_id' => $this->doctorUser->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $this->clinic->id,
        'is_active' => true,
    ]);

    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->doctorUser->id,
    ]);

    $appointment = Appointment::create([
        'doctor_id' => $this->doctor->id,
        'patient_id' => $patient->id,
        'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
        'appointment_date' => now()->addHour(),
        'appointment_end' => now()->addHour()->addMinutes(30),
        'status' => 'confirmed',
        'appointment_type' => 'video_call',
        'is_verified' => true,
        'reminder_sent' => false,
        'follow_up_required' => false,
        'prescription_given' => false,
    ]);

    $this->actingAs($this->doctorUser);
    $this->post(route('patient.summary'), [
        'patient_name' => 'Test Patient',
        'visits' => [],
    ])->assertRedirect(route('dental.today'));

    $this->postJson(route('patient.summary'), [
        'patient_name' => 'Test Patient',
        'visits' => [],
    ])->assertStatus(403)
        ->assertJson(['success' => false]);

    $this->actingAs($receptionist)
        ->get(route('video.room', $appointment))
        ->assertRedirect(route('dental.today'));

    $statefulHeaders = [
        'Origin' => config('app.url'),
        'Referer' => config('app.url').'/dental/today',
    ];

    $this->actingAs($receptionist)
        ->withHeaders($statefulHeaders)
        ->getJson('/api/doctor/patient-management/patient-diagnoses/'.$patient->id)
        ->assertStatus(403)
        ->assertJson(['success' => false]);

    $this->actingAs($this->doctorUser)
        ->withHeaders($statefulHeaders)
        ->getJson('/api/notifications')
        ->assertStatus(403)
        ->assertJson(['success' => false]);
});
