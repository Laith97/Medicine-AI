<?php

use App\Enums\Dental\DentalStaffRole;
use App\Livewire\Dental\AppointmentBoard;
use App\Livewire\Dental\TodayOverview;
use App\Models\Appointment;
use App\Models\AvailabilitySlot;
use App\Models\Dental\DentalScheduleBlock;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

it('searches patients asynchronously with strict clinic tenant isolation and paginates chart index', function () {
    $clinicA = Hospital::factory()->dental()->create();
    $clinicB = Hospital::factory()->dental()->create();

    $doctorA = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinicA->id]);
    Doctor::factory()->create(['user_id' => $doctorA->id, 'is_active' => true]);

    $doctorB = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinicB->id]);
    Doctor::factory()->create(['user_id' => $doctorB->id, 'is_active' => true]);

    // Seed 28 patients in clinic A to exercise pagination (> 24 per page)
    User::factory()->count(28)->create([
        'role' => 'patient',
        'hospital_id' => $clinicA->id,
        'primary_doctor_id' => $doctorA->id,
    ]);

    $needle = User::factory()->create([
        'name' => 'Zara Needle Patient',
        'phone' => '+966501112233',
        'role' => 'patient',
        'hospital_id' => $clinicA->id,
        'primary_doctor_id' => $doctorA->id,
    ]);

    $otherClinicMatch = User::factory()->create([
        'name' => 'Zara Foreign Patient',
        'phone' => '+966509998877',
        'role' => 'patient',
        'hospital_id' => $clinicB->id,
        'primary_doctor_id' => $doctorB->id,
    ]);

    $response = $this->actingAs($doctorA)
        ->getJson(route('dental.patients.search', ['q' => 'Zara']));

    $response->assertOk();
    $ids = collect($response->json('patients'))->pluck('id')->all();
    expect($ids)->toContain($needle->id);
    expect($ids)->not->toContain($otherClinicMatch->id);

    $this->actingAs($doctorA)
        ->get(route('dental.chart.index'))
        ->assertOk()
        ->assertSee('?page=2', false);

    $this->actingAs($doctorA)
        ->get(route('dental.chart.index', ['q' => 'Needle']))
        ->assertOk()
        ->assertSee('Zara Needle Patient');
});

it('reschedules appointments without self-conflict and blocks overlapping or holiday slots', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser1 = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor1 = Doctor::factory()->create(['user_id' => $doctorUser1->id, 'is_active' => true]);

    $doctorUser2 = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor2 = Doctor::factory()->create(['user_id' => $doctorUser2->id, 'is_active' => true]);

    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $doctorUser1->id,
    ]);

    $date = now()->addDays(2)->toDateString();

    $apt1 = Appointment::create([
        'doctor_id' => $doctor1->id,
        'patient_id' => $patient->id,
        'appointment_date' => Carbon::parse($date.' 10:00'),
        'appointment_end' => Carbon::parse($date.' 10:30'),
        'duration' => 30,
        'status' => 'confirmed',
        'appointment_type' => 'in_person',
        'reason' => 'Exam',
    ]);

    Appointment::create([
        'doctor_id' => $doctor1->id,
        'patient_id' => null,
        'guest_name' => 'Other Guest',
        'guest_phone' => '+966500000001',
        'guest_email' => 'other.guest@dental.local',
        'appointment_date' => Carbon::parse($date.' 12:00'),
        'appointment_end' => Carbon::parse($date.' 12:30'),
        'duration' => 30,
        'status' => 'confirmed',
        'appointment_type' => 'in_person',
    ]);

    DentalScheduleBlock::create([
        'hospital_id' => $clinic->id,
        'doctor_id' => $doctor2->id,
        'block_date' => $date,
        'start_time' => '14:00:00',
        'end_time' => '16:00:00',
        'reason' => 'Conference',
        'created_by' => $doctorUser1->id,
    ]);

    // Shift by 15 min (overlaps own previous slot) -> must succeed without self-conflict
    Livewire::actingAs($doctorUser1)
        ->test(AppointmentBoard::class)
        ->set('selectedDate', $date)
        ->call('openEditModal', $apt1->id)
        ->set('editTime', '10:15')
        ->set('editDuration', 45)
        ->set('editReason', 'Extended Exam')
        ->call('updateAppointment')
        ->assertHasNoErrors();

    $apt1->refresh();
    expect($apt1->appointment_date->format('H:i'))->toBe('10:15');
    expect((int) $apt1->duration)->toBe(45);
    expect($apt1->reason)->toBe('Extended Exam');

    // Moving into another appointment -> must fail with editTime error
    Livewire::actingAs($doctorUser1)
        ->test(AppointmentBoard::class)
        ->call('openEditModal', $apt1->id)
        ->set('editTime', '12:00')
        ->call('updateAppointment')
        ->assertHasErrors(['editTime']);

    // Moving into doctor2's blocked window -> must fail with editTime error
    Livewire::actingAs($doctorUser1)
        ->test(AppointmentBoard::class)
        ->call('openEditModal', $apt1->id)
        ->set('editDoctorId', (string) $doctor2->id)
        ->set('editTime', '14:30')
        ->call('updateAppointment')
        ->assertHasErrors(['editTime']);
});

it('converts guest appointments to clinic patients and reuses existing phone matches', function () {
    $clinic = Hospital::factory()->dental()->create();
    $otherClinic = Hospital::factory()->dental()->create();

    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);

    $receptionist = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'parent_user_id' => $doctorUser->id,
        'is_sub_user' => true,
        'sub_user_role' => DentalStaffRole::Receptionist->value,
    ]);
    $receptionist->is_active = true;
    $receptionist->save();

    $otherDoctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $otherClinic->id]);
    $otherDoctor = Doctor::factory()->create(['user_id' => $otherDoctorUser->id, 'is_active' => true]);

    $guestApt = Appointment::create([
        'doctor_id' => $doctor->id,
        'patient_id' => null,
        'guest_name' => 'Walk-in Guest',
        'guest_phone' => '+966551234567',
        'guest_email' => 'guest.walkin@example.com',
        'appointment_date' => now()->setTime(11, 0),
        'appointment_end' => now()->setTime(11, 30),
        'duration' => 30,
        'status' => 'confirmed',
        'appointment_type' => 'in_person',
    ]);

    Livewire::actingAs($receptionist)
        ->test(TodayOverview::class)
        ->call('convertGuestToPatient', $guestApt->id)
        ->assertHasNoErrors();

    $guestApt->refresh();
    expect($guestApt->patient_id)->not->toBeNull();
    $createdPatient = User::findOrFail($guestApt->patient_id);
    expect($createdPatient->hospital_id)->toBe($clinic->id);
    expect($createdPatient->name)->toBe('Walk-in Guest');

    // Second guest with same phone must link to the existing patient (no duplicate)
    $guestApt2 = Appointment::create([
        'doctor_id' => $doctor->id,
        'patient_id' => null,
        'guest_name' => 'Walk-in Guest Again',
        'guest_phone' => '+966551234567',
        'guest_email' => 'guest.again@dental.local',
        'appointment_date' => now()->addDay()->setTime(11, 0),
        'appointment_end' => now()->addDay()->setTime(11, 30),
        'duration' => 30,
        'status' => 'confirmed',
        'appointment_type' => 'in_person',
    ]);

    Livewire::actingAs($receptionist)
        ->test(AppointmentBoard::class)
        ->call('convertGuestToPatient', $guestApt2->id)
        ->assertHasNoErrors();

    expect($guestApt2->fresh()->patient_id)->toBe($createdPatient->id);

    // Cross-clinic conversion attempt must be denied (404 from scoped query)
    $foreignGuest = Appointment::create([
        'doctor_id' => $otherDoctor->id,
        'patient_id' => null,
        'guest_name' => 'Foreign Guest',
        'guest_phone' => '+966509999999',
        'appointment_date' => now()->setTime(15, 0),
        'appointment_end' => now()->setTime(15, 30),
        'duration' => 30,
        'status' => 'confirmed',
        'appointment_type' => 'in_person',
    ]);

    expect(fn () => Livewire::actingAs($doctorUser)
        ->test(AppointmentBoard::class)
        ->call('convertGuestToPatient', $foreignGuest->id)
    )->toThrow(ModelNotFoundException::class);

    expect($foreignGuest->fresh()->patient_id)->toBeNull();
});

it('enforces clinic holidays and partial doctor time-off blocks in public booking and permissions', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);

    $receptionist = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'parent_user_id' => $doctorUser->id,
        'is_sub_user' => true,
        'sub_user_role' => DentalStaffRole::Receptionist->value,
    ]);
    $receptionist->is_active = true;
    $receptionist->save();

    $targetDate = now()->addDays(3)->startOfDay();
    $dayOfWeek = strtolower($targetDate->format('l'));

    AvailabilitySlot::create([
        'doctor_id' => $doctor->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '09:00',
        'end_time' => '12:00',
        'slot_duration' => 60,
        'max_bookings_per_slot' => 1,
        'is_active' => true,
    ]);

    // Receptionist cannot create or delete blocks
    $this->actingAs($receptionist)
        ->post(route('dental.availability.blocks.store'), [
            'block_date' => $targetDate->toDateString(),
            'reason' => 'Unauthorized',
        ])->assertForbidden();

    // Owner creates partial block 10:00–11:00 -> only 09:00 and 11:00 remain
    $this->actingAs($doctorUser)
        ->post(route('dental.availability.blocks.store'), [
            'doctor_id' => $doctor->id,
            'block_date' => $targetDate->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'reason' => 'Personal Errand',
        ])->assertRedirect();

    $partialSlots = $this->getJson(route('dental.book.slots', [
        'clinic_slug' => $clinic->slug,
        'doctor_id' => $doctor->id,
        'date' => $targetDate->toDateString(),
    ]))->assertOk()->json('slots');

    expect(collect($partialSlots)->pluck('start_time')->all())->toBe(['09:00', '11:00']);

    // Owner adds full-day clinic holiday -> 0 slots and booking POST rejected
    $this->actingAs($doctorUser)
        ->post(route('dental.availability.blocks.store'), [
            'block_date' => $targetDate->toDateString(),
            'reason' => 'National Holiday',
        ])->assertRedirect();

    $holidaySlots = $this->getJson(route('dental.book.slots', [
        'clinic_slug' => $clinic->slug,
        'doctor_id' => $doctor->id,
        'date' => $targetDate->toDateString(),
    ]))->assertOk()->json('slots');

    expect($holidaySlots)->toBe([]);

    $this->post(route('dental.book.store', $clinic->slug), [
        'doctor_id' => $doctor->id,
        'appointment_date' => $targetDate->copy()->setTime(9, 0)->toDateTimeString(),
        'patient_name' => 'Holiday Patient',
        'patient_phone' => '+966501231234',
    ])->assertSessionHasErrors('appointment_date');
});
