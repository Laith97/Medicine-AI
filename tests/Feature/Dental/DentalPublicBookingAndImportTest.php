<?php

use App\Livewire\Dental\AppointmentBoard;
use App\Livewire\Dental\TodayOverview;
use App\Models\Appointment;
use App\Models\AvailabilitySlot;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

it('serves public booking for dental clinics and blocks general hospitals', function () {
    $general = Hospital::factory()->create(['clinic_type' => 'general']);
    $this->get(route('dental.book.show', $general->slug))->assertNotFound();

    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor = Doctor::factory()->create([
        'user_id' => $doctorUser->id,
        'is_active' => true,
        'appointment_duration' => 30,
        'auto_approve_appointments' => false,
    ]);

    $tomorrow = now()->addDay();
    AvailabilitySlot::create([
        'doctor_id' => $doctor->id,
        'day_of_week' => strtolower($tomorrow->format('l')),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'slot_duration' => 30,
        'is_active' => true,
    ]);

    $this->get(route('dental.book.show', $clinic->slug))->assertOk();

    $slotsRes = $this->getJson(route('dental.book.slots', [
        'clinic_slug' => $clinic->slug,
        'doctor_id' => $doctor->id,
        'date' => $tomorrow->toDateString(),
    ]))->assertOk();

    $firstSlot = $slotsRes->json('slots.0.datetime');
    expect($firstSlot)->not->toBeEmpty();

    // Create public booking
    $this->post(route('dental.book.store', $clinic->slug), [
        'doctor_id' => $doctor->id,
        'appointment_date' => $firstSlot,
        'patient_name' => 'Sara Ali',
        'patient_phone' => '+966555444333',
        'notes' => 'Teeth whitening consult',
    ])->assertRedirect(route('dental.book.show', $clinic->slug));

    $apt = Appointment::where('doctor_id', $doctor->id)
        ->where('guest_name', 'Sara Ali')
        ->firstOrFail();

    expect($apt->status)->toBe('pending');
    expect($apt->appointment_end)->not->toBeNull();

    // Duplicate slot rejected
    $this->post(route('dental.book.store', $clinic->slug), [
        'doctor_id' => $doctor->id,
        'appointment_date' => $firstSlot,
        'patient_name' => 'Other Patient',
        'patient_phone' => '+966555444999',
    ])->assertSessionHasErrors('appointment_date');

    // Off-hours booking outside AvailabilitySlot rejected
    $offHours = $tomorrow->copy()->setTime(3, 0)->toDateTimeString();
    $this->post(route('dental.book.store', $clinic->slug), [
        'doctor_id' => $doctor->id,
        'appointment_date' => $offHours,
        'patient_name' => 'Night Owl',
        'patient_phone' => '+966555444888',
    ])->assertSessionHasErrors('appointment_date');
});

it('prevents double-booking in AppointmentBoard, supports calendar modes, and generates review link for completed guests', function () {
    $clinic = Hospital::factory()->dental()->create([
        'google_review_url' => 'https://g.page/r/test-dental-review',
    ]);
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create(['role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);

    $date = today()->toDateString();

    // First booking succeeds in Calendar view
    $component = Livewire::actingAs($doctorUser)
        ->test(AppointmentBoard::class)
        ->assertSet('viewMode', 'calendar')
        ->set('selectedDate', $date)
        ->set('newPatientId', (string) $patient->id)
        ->set('newDoctorId', (string) $doctor->id)
        ->set('newTime', '10:00')
        ->set('newDuration', 30)
        ->call('createAppointment')
        ->assertHasNoErrors();

    // Overlapping booking rejected
    $component
        ->set('newPatientId', (string) $patient->id)
        ->set('newDoctorId', (string) $doctor->id)
        ->set('newTime', '10:15')
        ->set('newDuration', 30)
        ->call('createAppointment')
        ->assertHasErrors(['newTime']);

    // Week and list views render cleanly
    $component->call('setViewMode', 'week')->assertSet('viewMode', 'week')->assertOk();
    $component->call('setViewMode', 'list')->assertSet('viewMode', 'list')->assertOk();

    // Completed guest appointment still gets WhatsApp Google Review link in TodayOverview
    Appointment::create([
        'doctor_id' => $doctor->id,
        'patient_id' => null,
        'appointment_date' => today()->setTime(12, 0),
        'appointment_end' => today()->setTime(12, 30),
        'duration' => 30,
        'status' => 'completed',
        'guest_name' => 'Guest Visitor',
        'guest_phone' => '+966501234567',
        'guest_email' => 'guest.review@dental.local',
    ]);

    Livewire::actingAs($doctorUser)
        ->test(TodayOverview::class)
        ->assertSee('wa.me/966501234567', false);
});

it('imports patients from CSV with column mapping and skips duplicates', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);

    $csv = "Name,Phone,Allergies,Notes\n".
        "Omar Hassan,+966501112233,\"Penicillin, Latex\",Upper molar pain\n".
        "Omar Duplicate,+966501112233,None,Should skip\n".
        "Lina Nour,+966504445566,,Routine check\n";

    $file = UploadedFile::fake()->createWithContent('patients.csv', $csv);

    $previewRes = $this->actingAs($doctorUser)
        ->post(route('dental.patients.import.preview'), ['import_file' => $file])
        ->assertRedirect(route('dental.patients.index'));

    $preview = session('dental_import_preview');
    expect($preview)->toBeArray();
    expect($preview['total_rows'])->toBe(3);

    $this->actingAs($doctorUser)
        ->post(route('dental.patients.import.commit'), [
            'token' => $preview['token'],
            'mapping' => [
                'name' => 0,
                'phone' => 1,
                'allergies' => 2,
                'notes' => 3,
            ],
        ])->assertRedirect(route('dental.patients.index'));

    $omar = User::where('hospital_id', $clinic->id)->where('name', 'Omar Hassan')->firstOrFail();
    $lina = User::where('hospital_id', $clinic->id)->where('name', 'Lina Nour')->firstOrFail();
    expect(User::where('hospital_id', $clinic->id)->where('name', 'Omar Duplicate')->exists())->toBeFalse();

    $pd = PatientData::where('assigned_patient_id', $omar->id)->firstOrFail();
    expect($pd->allergies)->toContain('Penicillin');
    expect($pd->allergies)->toContain('Latex');
    expect($lina->role)->toBe('patient');
});
