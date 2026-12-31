<?php

use App\Models\Dental\DentalExpense;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalInsuranceClaim;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalTreatmentPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('manages CDT codes and insurance claim lifecycle with PDF and tenant isolation', function () {
    $clinic = Hospital::factory()->dental()->create(['name' => 'Claims Dental']);
    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Claims Dental']);
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $otherOwner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $otherClinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
    Doctor::factory()->create(['user_id' => $otherOwner->id, 'is_active' => true]);
    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    // Store procedure with CDT code
    $this->actingAs($owner)->post(route('dental.procedures.store'), [
        'name_en' => 'Zirconia Crown',
        'name_ar' => 'تاج زيركونيا',
        'category' => 'prosthodontics',
        'cdt_code' => 'd2740',
        'default_price' => 600,
        'color_code' => '#DE6262',
    ])->assertRedirect();

    $proc = DentalProcedure::forClinic($clinic)->where('name_en', 'Zirconia Crown')->latest('id')->firstOrFail();
    expect($proc->cdt_code)->toBe('D2740');

    $chart = app(DentalTreatmentPlanService::class)->getOrCreateChart($clinic, $patient, $owner->id);
    $plan = DentalTreatmentPlan::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'title' => 'Crown Plan',
        'status' => 'active',
        'total_amount' => 600,
        'discount_amount' => 0,
        'net_amount' => 600,
    ]);
    DentalToothRecord::create([
        'hospital_id' => $clinic->id,
        'dental_chart_id' => $chart->id,
        'treatment_plan_id' => $plan->id,
        'patient_id' => $patient->id,
        'tooth_number' => 21,
        'procedure_id' => $proc->id,
        'procedure_name_snapshot' => 'Zirconia Crown',
        'status' => 'planned',
        'price' => 600,
    ]);

    // Auto-populate claim from treatment plan
    $this->actingAs($owner)->post(route('dental.claims.store'), [
        'patient_id' => $patient->id,
        'treatment_plan_id' => $plan->id,
        'payer_name' => 'Bupa Dental',
        'policy_number' => 'POL-12345',
        'covered_amount' => 450,
    ])->assertRedirect();

    $claim = DentalInsuranceClaim::forClinic($clinic)->firstOrFail();
    expect((float) $claim->billed_amount)->toBe(600.0)
        ->and((float) $claim->covered_amount)->toBe(450.0)
        ->and((float) $claim->patient_portion)->toBe(150.0)
        ->and($claim->items[0]['cdt_code'])->toBe('D2740');

    // Submit claim -> non-draft cannot be deleted
    $this->actingAs($owner)->patch(route('dental.claims.status', $claim), [
        'status' => 'submitted',
    ])->assertRedirect();
    expect($claim->fresh()->submitted_at)->not->toBeNull();

    $this->actingAs($owner)->delete(route('dental.claims.destroy', $claim))
        ->assertRedirect()
        ->assertSessionHas('dental_error');
    expect(DentalInsuranceClaim::find($claim->id))->not->toBeNull();

    // PDF streams cleanly and cross-clinic access is blocked
    $this->actingAs($owner)->get(route('dental.claims.pdf', $claim))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    $this->actingAs($otherOwner)->get(route('dental.claims.pdf', $claim))->assertForbidden();

    // Denied resets covered amount to 0
    $this->actingAs($owner)->patch(route('dental.claims.status', $claim), [
        'status' => 'denied',
        'denial_reason' => 'Waiting period',
    ])->assertRedirect();
    expect((float) $claim->fresh()->covered_amount)->toBe(0.0)
        ->and((float) $claim->fresh()->patient_portion)->toBe(600.0)
        ->and($claim->fresh()->denial_reason)->toBe('Waiting period');
});

it('exports accounting CSVs with UTF-8 BOM, formula escaping, and tenant isolation', function () {
    $clinic = Hospital::factory()->dental()->create(['name' => 'Export Dental']);
    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Export Dental']);
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
    $patient = User::factory()->create([
        'name' => '=CMD|calc',
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    $inst = DentalInstallment::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'installment_number' => 1,
        'total_installments' => 1,
        'total_amount' => 500,
        'paid_amount' => 500,
        'status' => 'paid',
        'paid_at' => now(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $clinic->id,
        'dental_installment_id' => $inst->id,
        'patient_id' => $patient->id,
        'amount' => 500,
        'entry_type' => 'payment',
        'payment_method' => 'cash',
        'collected_by' => $owner->id,
        'paid_at' => now(),
    ]);

    DentalExpense::create([
        'hospital_id' => $clinic->id,
        'category' => 'supplies',
        'description' => 'Clinic Gloves',
        'amount' => 100,
        'payment_method' => 'card',
        'expense_date' => today()->toDateString(),
    ]);
    DentalExpense::create([
        'hospital_id' => $otherClinic->id,
        'category' => 'rent',
        'description' => 'Secret Other Rent',
        'amount' => 9999,
        'payment_method' => 'bank_transfer',
        'expense_date' => today()->toDateString(),
    ]);

    $paymentsCsv = $this->actingAs($owner)
        ->get(route('dental.finance.export', ['type' => 'payments']))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->streamedContent();

    expect(str_starts_with($paymentsCsv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($paymentsCsv)->toContain("'=CMD|calc")
        ->and($paymentsCsv)->toContain('500.00');

    $expensesCsv = $this->actingAs($owner)
        ->get(route('dental.finance.export', ['type' => 'expenses']))
        ->assertOk()
        ->streamedContent();

    expect($expensesCsv)->toContain('Clinic Gloves')
        ->and($expensesCsv)->not->toContain('Secret Other Rent');

    $pnlCsv = $this->actingAs($owner)
        ->get(route('dental.finance.export', ['type' => 'pnl']))
        ->assertOk()
        ->streamedContent();

    expect($pnlCsv)->toContain('400.00');
});
