<?php

use App\Models\Dental\DentalLabOrder;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;

it('allows zero-login dental lab portal viewing and status transitions', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create([
        'name' => 'Ahmad Mansour',
        'phone' => '+966500001122',
        'role' => 'patient',
        'hospital_id' => $clinic->id,
    ]);

    $order = DentalLabOrder::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'tooth_number' => 21,
        'material' => 'Zirconia Crown',
        'shade' => 'A2',
        'lab_name' => 'Precision Lab',
        'status' => 'sent',
    ]);

    // Public GET works without login and hides patient phone number
    $this->get(route('dental.lab-track.show', $order->public_token))
        ->assertOk()
        ->assertSee('Zirconia Crown')
        ->assertSee('Ahmad M.')
        ->assertDontSee('+966500001122');

    // Public status transitions: received -> in_progress -> ready
    foreach (['received', 'in_progress', 'ready'] as $nextStatus) {
        $this->postJson(route('dental.lab-track.update', $order->public_token), [
            'status' => $nextStatus,
        ])->assertOk()->assertJsonPath('status', $nextStatus);

        $order->refresh();
        expect($order->status)->toBe($nextStatus);
        expect($order->status_updated_at)->not->toBeNull();
    }

    // Invalid status returns 422
    $this->postJson(route('dental.lab-track.update', $order->public_token), [
        'status' => 'deleted',
    ])->assertUnprocessable();

    // Unknown token returns 404
    $this->get(route('dental.lab-track.show', '00000000-0000-0000-0000-000000000000'))
        ->assertNotFound();
});
