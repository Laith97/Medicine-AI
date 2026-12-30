<?php

use App\Models\Admin;
use App\Models\AvailabilitySlot;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\DoctorNote;
use App\Models\Hospital;
use App\Models\Prescription;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin');

    $this->post('/admin/users', [
        'name' => 'Dr. Parity',
        'email' => 'dr.parity@medcura.test',
        'phone' => '+15550001111',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'role' => 'doctor',
        'specialty_select' => 'Dentist',
        'specialty' => 'Dentist',
    ])->assertRedirect()->assertSessionHasNoErrors();

    Auth::guard('admin')->logout();
    Auth::guard('web')->logout();
    Auth::shouldUse('web');

    $this->post('/login', [
        'email' => 'dr.parity@medcura.test',
        'password' => 'Password123!',
    ])->assertRedirect('/dental/today');

    $this->doctor = User::where('email', 'dr.parity@medcura.test')->firstOrFail();
    $this->clinic = $this->doctor->hospital;
    $this->doctorProfile = $this->doctor->doctor;

    $this->patient = User::create([
        'name' => 'Dental Patient',
        'email' => 'patient.parity@medcura.test',
        'phone' => '+15550002222',
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'password' => Hash::make(Str::random(24)),
    ]);
});

test('dental workspace exposes all P0 core parity screens', function () {
    $urls = [
        '/dental/availability',
        '/dental/notes',
        '/dental/prescriptions',
        '/dental/messages',
        '/dental/notifications',
        '/dental/notifications/preferences',
        '/dental/profile',
    ];

    foreach ($urls as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('medcura-ai-logo-transparent.png', false);
    }
});

test('dentist can manage working hours and appointment settings', function () {
    $this->post('/dental/availability', [
        'day_of_week' => 'tuesday',
        'start_time' => '09:00',
        'end_time' => '12:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $slot = AvailabilitySlot::where('doctor_id', $this->doctorProfile->id)->firstOrFail();
    expect($slot->day_of_week)->toBe('tuesday')
        ->and($slot->slot_duration)->toBe(30)
        ->and($slot->is_active)->toBeTrue();

    // Overlapping slot is rejected
    $this->post('/dental/availability', [
        'day_of_week' => 'tuesday',
        'start_time' => '11:00',
        'end_time' => '13:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertSessionHasErrors('start_time');
    expect(AvailabilitySlot::where('doctor_id', $this->doctorProfile->id)->count())->toBe(1);

    // Update slot
    $this->put("/dental/availability/{$slot->id}", [
        'day_of_week' => 'wednesday',
        'start_time' => '10:00',
        'end_time' => '14:00',
        'slot_duration' => 45,
        'max_bookings_per_slot' => 2,
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($slot->fresh()->day_of_week)->toBe('wednesday')
        ->and($slot->fresh()->slot_duration)->toBe(45);

    // Toggle active
    $this->post("/dental/availability/{$slot->id}/toggle")->assertRedirect();
    expect($slot->fresh()->is_active)->toBeFalse();

    // Appointment settings: auto-approve
    $this->put('/dental/appointment-settings', [
        'auto_approve_appointments' => '1',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->doctorProfile->fresh()->auto_approve_appointments)->toBeTrue();

    // Delete slot
    $this->delete("/dental/availability/{$slot->id}")->assertRedirect();
    expect(AvailabilitySlot::find($slot->id))->toBeNull();
});

test('dentist can manage clinical notes, prescriptions and diagnoses', function () {
    // Clinical note
    $this->post('/dental/notes', [
        'title' => 'Post-op instructions',
        'note_text' => 'Soft diet for 48 hours.',
        'patient_id' => $this->patient->id,
        'category' => 'follow_up',
        'is_private' => '1',
        'follow_up_required' => '1',
        'follow_up_date' => now()->addWeek()->toDateString(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $note = DoctorNote::where('doctor_id', $this->doctor->id)->firstOrFail();
    expect($note->patient_id)->toBe($this->patient->id)
        ->and($note->is_private)->toBeTrue()
        ->and($note->follow_up_required)->toBeTrue();

    $this->put("/dental/notes/{$note->id}", [
        'title' => 'Updated post-op instructions',
        'note_text' => 'Soft diet for 72 hours.',
        'patient_id' => $this->patient->id,
        'category' => 'clinical',
        'is_private' => '0',
        'follow_up_required' => '0',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($note->fresh()->title)->toBe('Updated post-op instructions')
        ->and($note->fresh()->is_private)->toBeFalse();

    // Prescription without appointment (appointment_id nullable)
    $this->post('/dental/prescriptions', [
        'patient_id' => $this->patient->id,
        'medication_name' => 'Amoxicillin',
        'dosage' => '500mg',
        'frequency' => 'TID',
        'duration' => '7 days',
        'quantity' => 21,
        'refills' => 0,
        'route' => 'oral',
        'form' => 'capsule',
        'indication' => 'Dental infection',
        'instructions' => 'Take after food',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $prescription = Prescription::where('doctor_id', $this->doctor->id)->firstOrFail();
    expect($prescription->patient_id)->toBe($this->patient->id)
        ->and($prescription->appointment_id)->toBeNull()
        ->and($prescription->medication_name)->toBe('Amoxicillin');

    // Diagnosis
    $this->post('/dental/diagnoses', [
        'patient_id' => $this->patient->id,
        'diagnosis_text' => 'Acute pulpitis',
        'severity' => 'high',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $diagnosis = Diagnosis::where('doctor_id', $this->doctor->id)->firstOrFail();
    expect($diagnosis->patient_id)->toBe($this->patient->id)
        ->and($diagnosis->severity)->toBe('high');

    // Delete all three
    $this->delete("/dental/notes/{$note->id}")->assertRedirect();
    $this->delete("/dental/prescriptions/{$prescription->id}")->assertRedirect();
    $this->delete("/dental/diagnoses/{$diagnosis->id}")->assertRedirect();

    expect(DoctorNote::withTrashed()->find($note->id)->trashed())->toBeTrue()
        ->and(Prescription::find($prescription->id))->toBeNull()
        ->and(Diagnosis::find($diagnosis->id))->toBeNull();
});

test('dentist can send sms and view the message log', function () {
    $this->post('/dental/messages/sms', [
        'patient_id' => $this->patient->id,
        'phone' => '+15550002222',
        'message' => 'Your appointment is confirmed for tomorrow at 10:00.',
    ])->assertRedirect()->assertSessionHas('dental_success');

    $this->assertDatabaseHas('sms_send_logs', [
        'recipient' => '+15550002222',
        'hospital_id' => $this->clinic->id,
        'context_type' => 'dental_message',
    ]);

    $this->get('/dental/messages')->assertOk()->assertSee('Your appointment is confirmed');
});

test('dentist can manage notification preferences and read notifications', function () {
    $notificationId = (string) Str::uuid();
    DB::table('notifications')->insert([
        'id' => $notificationId,
        'type' => 'App\\Notifications\\GenericNotification',
        'notifiable_type' => User::class,
        'notifiable_id' => $this->doctor->id,
        'data' => json_encode(['title' => 'Test Alert', 'message' => 'Hello dentist']),
        'read_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->get('/dental/notifications')
        ->assertOk()
        ->assertSee('Test Alert')
        ->assertSee('Hello dentist');

    $this->post("/dental/notifications/{$notificationId}/read")->assertRedirect();
    expect(DB::table('notifications')->where('id', $notificationId)->value('read_at'))->not->toBeNull();

    $secondId = (string) Str::uuid();
    DB::table('notifications')->insert([
        'id' => $secondId,
        'type' => 'App\\Notifications\\GenericNotification',
        'notifiable_type' => User::class,
        'notifiable_id' => $this->doctor->id,
        'data' => json_encode(['title' => 'Second Alert']),
        'read_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->post('/dental/notifications/read-all')->assertRedirect();
    expect(DB::table('notifications')->where('id', $secondId)->value('read_at'))->not->toBeNull();

    $this->put('/dental/notifications/preferences', [
        'in_app_enabled' => '1',
        'email_enabled' => '0',
        'sms_enabled' => '1',
        'frequency' => 'daily',
        'quiet_hours_start' => '22:00',
        'quiet_hours_end' => '07:00',
        'respect_quiet_hours' => '1',
        'appointment_reminder' => '1',
        'review_submitted' => '0',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $prefs = DB::table('notification_preferences')->where('user_id', $this->doctor->id)->first();
    expect((bool) $prefs->in_app_enabled)->toBeTrue()
        ->and((bool) $prefs->email_enabled)->toBeFalse()
        ->and((bool) $prefs->sms_enabled)->toBeTrue()
        ->and($prefs->frequency)->toBe('daily')
        ->and((bool) $prefs->appointment_reminder)->toBeTrue();
});

test('dentist can update profile details and password', function () {
    $this->put('/dental/profile', [
        'name' => 'Dr. Updated Parity',
        'email' => 'dr.updated@medcura.test',
        'phone' => '+15550003333',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $fresh = $this->doctor->fresh();
    expect($fresh->name)->toBe('Dr. Updated Parity')
        ->and($fresh->email)->toBe('dr.updated@medcura.test')
        ->and($fresh->phone)->toBe('+15550003333');

    $this->put('/dental/profile/password', [
        'current_password' => 'Password123!',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(Hash::check('NewPassword123!', $this->doctor->fresh()->password))->toBeTrue();
});

test('auto-approve confirms public bookings and notifies the dentist', function () {
    $this->put('/dental/appointment-settings', ['auto_approve_appointments' => '1'])->assertRedirect();

    $tomorrow = now()->addDay();
    $this->post('/dental/availability', [
        'day_of_week' => strtolower($tomorrow->format('l')),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $slots = $this->getJson(route('dental.book.slots', [
        'clinic_slug' => $this->clinic->slug,
        'doctor_id' => $this->doctorProfile->id,
        'date' => $tomorrow->toDateString(),
    ]))->assertOk()->json('slots');

    expect($slots)->not->toBeEmpty();

    $this->post(route('dental.book.store', $this->clinic->slug), [
        'doctor_id' => $this->doctorProfile->id,
        'appointment_date' => $slots[0]['datetime'],
        'patient_name' => 'Walk-in Patient',
        'patient_phone' => '+15550006666',
    ])->assertRedirect();

    $appointment = \App\Models\Appointment::where('doctor_id', $this->doctorProfile->id)
        ->where('guest_name', 'Walk-in Patient')
        ->firstOrFail();

    expect($appointment->status)->toBe('confirmed')
        ->and($appointment->confirmed_at)->not->toBeNull();

    expect(DB::table('notifications')
        ->where('notifiable_type', User::class)
        ->where('notifiable_id', $this->doctor->id)
        ->count())->toBeGreaterThan(0);

    $this->get('/dental/notifications')->assertOk()->assertSee('Appointment booked');
});

test('dental P0 records from another clinic are rejected', function () {
    $otherClinic = Hospital::create([
        'name' => 'Other Dental Clinic',
        'slug' => 'other-dental-'.Str::lower(Str::random(5)),
        'clinic_type' => 'dental',
        'email' => 'other@medcura.test',
        'phone' => '+15550004444',
        'currency' => 'USD',
        'is_active' => true,
    ]);

    $otherUser = User::create([
        'name' => 'Other Dentist',
        'email' => 'other.dentist@medcura.test',
        'phone' => '+15550005555',
        'role' => 'doctor',
        'hospital_id' => $otherClinic->id,
        'password' => Hash::make(Str::random(24)),
    ]);

    $otherDoctor = Doctor::create([
        'user_id' => $otherUser->id,
        'specialty_id' => Specialty::firstOrFail()->id,
        'license_number' => 'OTHER-'.Str::upper(Str::random(6)),
        'is_active' => true,
    ]);

    $otherSlot = AvailabilitySlot::create([
        'doctor_id' => $otherDoctor->id,
        'day_of_week' => 'monday',
        'start_time' => '09:00',
        'end_time' => '12:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
        'is_active' => true,
    ]);

    $otherNote = DoctorNote::create([
        'doctor_id' => $otherUser->id,
        'title' => 'Other clinic note',
        'note_text' => 'Confidential',
        'note_type' => 'text',
    ]);

    $this->get('/dental/availability')->assertOk()->assertDontSee('Other Dentist');

    $this->put("/dental/availability/{$otherSlot->id}", [
        'day_of_week' => 'monday',
        'start_time' => '09:00',
        'end_time' => '10:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertForbidden();

    $this->delete("/dental/availability/{$otherSlot->id}")->assertForbidden();
    $this->delete("/dental/notes/{$otherNote->id}")->assertForbidden();
});
