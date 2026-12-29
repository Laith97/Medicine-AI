<?php

use App\Livewire\Dental\TodayOverview;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalProcedure;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalTreatmentPlanService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('splits treatment plan balance accurately across installments and tracks partial/full payments', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create(['role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);
    $procedure = DentalProcedure::forClinic($clinic)->firstOrFail();

    // Create a $1000 plan (1000 / 3 = 333.33, 333.33, 333.34)
    $this->actingAs($doctorUser)
        ->postJson(route('dental.api.tooth-records.store', $patient), [
            'tooth_number' => 11,
            'procedure_id' => $procedure->id,
            'price' => 1000,
            'status' => 'planned',
        ])->assertCreated();

    $syncRes = $this->actingAs($doctorUser)
        ->postJson(route('dental.api.treatment-plan.sync-installments', $patient), [
            'installment_count' => 3,
            'first_due_date' => now()->toDateString(),
        ])->assertOk();

    $installments = DentalInstallment::forClinic($clinic)
        ->where('patient_id', $patient->id)
        ->orderBy('installment_number')
        ->get();

    expect($installments)->toHaveCount(3);
    expect(round((float) $installments->sum('total_amount'), 2))->toBe(1000.0);
    expect((float) $installments[2]->total_amount)->toBe(333.34);

    $service = app(DentalTreatmentPlanService::class);
    $first = $installments[0];

    // Partial payment
    $afterPartial = $service->collectPayment($first, 100.00, 'cash', $doctorUser);
    expect($afterPartial->status)->toBe('partial');
    expect((float) $afterPartial->paid_amount)->toBe(100.0);
    expect($afterPartial->remaining_amount)->toBe(233.33);
    expect($afterPartial->receipt_number)->toStartWith('RCP-');

    // Overpayment rejected
    expect(fn () => $service->collectPayment($afterPartial, 500.00, 'card', $doctorUser))
        ->toThrow(ValidationException::class);

    // Complete remaining balance
    $afterFull = $service->collectPayment($afterPartial, 233.33, 'card', $doctorUser);
    expect($afterFull->status)->toBe('paid');
    expect($afterFull->remaining_amount)->toBe(0.0);

    // PDF receipt streams cleanly
    $pdfResponse = $this->actingAs($doctorUser)
        ->get(route('dental.installments.receipt', $afterFull));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');
});

it('tracks multi-day partial payments accurately for yesterday revenue and renders Arabic RTL receipt', function () {
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create(['role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);
    $procedure = DentalProcedure::forClinic($clinic)->firstOrFail();

    $this->actingAs($doctorUser)
        ->postJson(route('dental.api.tooth-records.store', $patient), [
            'tooth_number' => 12,
            'procedure_id' => $procedure->id,
            'price' => 300,
            'status' => 'planned',
        ])->assertCreated();

    $installment = DentalInstallment::forClinic($clinic)->where('patient_id', $patient->id)->firstOrFail();
    $service = app(DentalTreatmentPlanService::class);

    // Day 1 (yesterday): collect $100
    $this->travelTo(now()->subDay()->setTime(14, 0));
    $service->collectPayment($installment, 100.00, 'cash', $doctorUser);

    // Day 2 (today): collect remaining $200
    $this->travelBack();
    $service->collectPayment($installment->fresh(), 200.00, 'card', $doctorUser);

    // Yesterday revenue must be exactly $100.00 (NOT $300 or $0)
    Livewire::actingAs($doctorUser)
        ->test(TodayOverview::class)
        ->assertViewHas('yesterdayRevenue', 100.0);

    // Arabic RTL receipt view renders dir="rtl" and Arabic headings, and streams valid PDF
    $this->actingAs($doctorUser)->post(route('dental.locale'), ['locale' => 'ar']);

    $html = view('dental.pdf.receipt', [
        'installment' => $installment->fresh(['patient', 'treatmentPlan', 'collector']),
        'clinic' => $clinic,
        'locale' => 'ar',
    ])->render();
    expect($html)->toContain('dir="rtl"');
    expect($html)->toContain('إيصال استلام دفعة');

    $pdfRes = $this->actingAs($doctorUser)
        ->get(route('dental.installments.receipt', $installment));
    $pdfRes->assertOk();
    expect($pdfRes->headers->get('content-type'))->toContain('application/pdf');
});
