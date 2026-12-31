<?php

use App\Enums\Dental\DentalStaffRole;
use App\Livewire\Dental\FinanceAndLabs;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\User;
use App\Services\Dental\DentalAnalyticsService;
use App\Services\Dental\DentalTreatmentPlanService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('streams printable Rx PDF in English and Arabic RTL with allergy warning and bundle support', function () {
    $clinic = Hospital::factory()->dental()->create();
    $otherClinic = Hospital::factory()->dental()->create();

    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id, 'name' => 'Dr. Smile']);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true, 'license_number' => 'DEN-9988']);

    $receptionist = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'parent_user_id' => $doctorUser->id,
        'is_sub_user' => true,
        'sub_user_role' => DentalStaffRole::Receptionist->value,
    ]);
    $receptionist->is_active = true;
    $receptionist->save();

    $otherDoctor = User::factory()->create(['role' => 'doctor', 'hospital_id' => $otherClinic->id]);
    Doctor::factory()->create(['user_id' => $otherDoctor->id, 'is_active' => true]);

    $patient = User::factory()->create(['role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);
    PatientData::create([
        'name' => $patient->name,
        'age' => 30,
        'gender' => 'male',
        'user_id' => $doctorUser->id,
        'assigned_patient_id' => $patient->id,
        'allergies' => ['Penicillin'],
    ]);

    $rx1 = Prescription::create([
        'doctor_id' => $doctorUser->id,
        'patient_id' => $patient->id,
        'medication_name' => 'Clindamycin',
        'dosage' => '300mg',
        'frequency' => 'TID',
        'duration' => '7 days',
        'generic_allowed' => true,
    ]);

    $rx2 = Prescription::create([
        'doctor_id' => $doctorUser->id,
        'patient_id' => $patient->id,
        'medication_name' => 'Ibuprofen',
        'dosage' => '400mg',
        'frequency' => 'PRN',
        'duration' => '5 days',
        'generic_allowed' => true,
    ]);

    // Single EN PDF
    $enPdf = $this->actingAs($doctorUser)->get(route('dental.prescriptions.print', $rx1));
    $enPdf->assertOk();
    expect($enPdf->headers->get('content-type'))->toContain('application/pdf');

    // Bundle AR RTL view + PDF
    $this->actingAs($doctorUser)->post(route('dental.locale'), ['locale' => 'ar']);
    $html = view('dental.pdf.prescription', [
        'clinic' => $clinic,
        'prescription' => $rx1,
        'prescriptions' => collect([$rx1, $rx2]),
        'patient' => $patient,
        'patientData' => PatientData::where('assigned_patient_id', $patient->id)->first(),
        'doctorUser' => $doctorUser,
        'doctorProfile' => Doctor::where('user_id', $doctorUser->id)->first(),
        'locale' => 'ar',
    ])->render();

    expect($html)->toContain('dir="rtl"');
    expect($html)->toContain('Penicillin');
    expect($html)->toContain('Clindamycin');
    expect($html)->toContain('Ibuprofen');
    expect($html)->toContain('DEN-9988');

    $arPdf = $this->actingAs($doctorUser)->get(route('dental.prescriptions.print', [$rx1, 'bundle' => 1]));
    $arPdf->assertOk();
    expect($arPdf->headers->get('content-type'))->toContain('application/pdf');

    // Receptionist and foreign clinic denied
    $this->actingAs($receptionist)->get(route('dental.prescriptions.print', $rx1))->assertForbidden();
    $this->actingAs($otherDoctor)->get(route('dental.prescriptions.print', $rx1))->assertForbidden();
});

it('creates standalone charges with tax, collects via bank transfer, refunds cleanly, and voids unpaid charges', function () {
    $clinic = Hospital::factory()->dental()->create(['tax_rate' => 15.00]);
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create(['role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);

    $service = app(DentalTreatmentPlanService::class);
    $analytics = app(DentalAnalyticsService::class);

    // 1. Standalone taxed charge: 100.00 + 15% = 115.00
    $charge = $service->createStandaloneCharge($clinic, $patient, 'Whitening Kit', 100.00, today(), true);
    expect((float) $charge->tax_amount)->toBe(15.0);
    expect((float) $charge->total_amount)->toBe(115.0);
    expect($charge->treatment_plan_id)->toBeNull();

    // 2. Collect full payment via bank_transfer
    $paid = $service->collectPayment($charge, 115.00, 'bank_transfer', $doctorUser, 'Wire ref #123');
    expect($paid->status)->toBe('paid');
    expect($paid->payment_method)->toBe('bank_transfer');

    // Receipt PDF renders tax + description + bank transfer
    $receiptHtml = view('dental.pdf.receipt', [
        'installment' => $paid->fresh(['patient', 'treatmentPlan', 'collector', 'payments']),
        'clinic' => $clinic,
        'locale' => 'en',
    ])->render();
    expect($receiptHtml)->toContain('Whitening Kit');
    expect($receiptHtml)->toContain('Bank Transfer');
    expect($receiptHtml)->toContain('15.00');

    // 3. Cannot void a charge that has collected payments
    expect(fn () => $service->voidInstallment($paid, $doctorUser, 'Mistake'))
        ->toThrow(ValidationException::class);

    // 4. Cannot refund more than paid
    expect(fn () => $service->refundPayment($paid, 200.00, 'bank_transfer', $doctorUser, 'Too much'))
        ->toThrow(ValidationException::class);

    // 5. Partial refund of 40.00 -> net paid is 75.00 and net revenue is 75.00
    $refunded = $service->refundPayment($paid, 40.00, 'bank_transfer', $doctorUser, 'Returned tray');
    expect((float) $refunded->paid_amount)->toBe(75.0);
    expect($refunded->status)->toBe('partial');

    $refundEntry = DentalInstallmentPayment::where('dental_installment_id', $paid->id)
        ->where('entry_type', DentalInstallmentPayment::TYPE_REFUND)
        ->first();
    expect($refundEntry)->not->toBeNull();
    expect((float) $refundEntry->amount)->toBe(-40.0);

    $todayRevenue = $analytics->revenue($clinic, today()->startOfDay(), today()->copy()->addDay());
    expect($todayRevenue)->toBe(75.0);

    // 6. Unpaid untaxed charge can be voided and is excluded from outstandingTotal()
    $unpaid = $service->createStandaloneCharge($clinic, $patient, 'Cancelled Guard', 200.00, today(), false);
    expect((float) $unpaid->tax_amount)->toBe(0.0);
    expect(DentalInstallment::outstandingTotal($clinic))->toBe(240.0); // (115-75) + 200

    $voided = $service->voidInstallment($unpaid, $doctorUser, 'Patient declined');
    expect($voided->status)->toBe('voided');
    expect($voided->remaining_amount)->toBe(0.0);
    expect(DentalInstallment::outstandingTotal($clinic))->toBe(40.0);
});

it('builds accurate daily close-out report and streams PDF', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['name' => 'Owner Dentist', 'role' => 'doctor', 'hospital_id' => $clinic->id]);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);

    $receptionist = User::factory()->create([
        'name' => 'Front Desk',
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'parent_user_id' => $doctorUser->id,
        'is_sub_user' => true,
        'sub_user_role' => DentalStaffRole::Receptionist->value,
    ]);
    $receptionist->is_active = true;
    $receptionist->save();

    $patient = User::factory()->create(['role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);
    $service = app(DentalTreatmentPlanService::class);
    $analytics = app(DentalAnalyticsService::class);

    $c1 = $service->createStandaloneCharge($clinic, $patient, 'Charge 1', 100.00, today(), false);
    $c2 = $service->createStandaloneCharge($clinic, $patient, 'Charge 2', 200.00, today(), false);

    $service->collectPayment($c1, 100.00, 'cash', $receptionist);
    $service->collectPayment($c2, 150.00, 'card', $doctorUser);
    $service->collectPayment($c2->fresh(), 50.00, 'bank_transfer', $doctorUser);
    $service->refundPayment($c1->fresh(), 20.00, 'cash', $receptionist, 'Discount adj');

    $report = $analytics->dailyCloseout($clinic, today());
    expect($report['gross_collected'])->toBe(300.0);
    expect($report['total_refunded'])->toBe(20.0);
    expect($report['net_collected'])->toBe(280.0);
    expect($report['by_method'])->toBe([
        'cash' => 80.0,
        'card' => 150.0,
        'bank_transfer' => 50.0,
    ]);
    expect(count($report['by_collector']))->toBe(2);

    $pdf = $this->actingAs($receptionist)->get(route('dental.finance.closeout.pdf', ['date' => today()->toDateString()]));
    $pdf->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf');
});

it('searches and paginates Finance & Labs beyond 100 installments', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create(['name' => 'Alpha Patient', 'role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);

    $rows = [];
    for ($i = 1; $i <= 105; $i++) {
        $rows[] = [
            'hospital_id' => $clinic->id,
            'patient_id' => $patient->id,
            'treatment_plan_id' => null,
            'description' => $i === 105 ? 'Unique Needle Retainer' : "Routine Charge {$i}",
            'installment_number' => 1,
            'total_installments' => 1,
            'total_amount' => 50.00,
            'tax_amount' => 0.00,
            'paid_amount' => 0.00,
            'due_date' => today()->toDateString(),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
    DentalInstallment::insert($rows);

    Livewire::actingAs($doctorUser)
        ->test(FinanceAndLabs::class)
        ->set('search', 'Unique Needle Retainer')
        ->assertSee('Unique Needle Retainer')
        ->assertDontSee('Routine Charge 1');
});
