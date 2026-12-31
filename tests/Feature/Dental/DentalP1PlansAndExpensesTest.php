<?php

use App\Livewire\Dental\FinanceAndLabs;
use App\Models\Dental\DentalExpense;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('supports multi-option phased treatment plans without double-billing draft options', function () {
    $clinic = Hospital::factory()->dental()->create(['name' => 'Plans Dental']);
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    $proc = DentalProcedure::create([
        'hospital_id' => $clinic->id,
        'name_en' => 'Zirconia Crown',
        'name_ar' => 'تاج زيركونيا',
        'category' => 'prosthodontics',
        'default_price' => 400,
        'color_code' => '#DE6262',
        'is_active' => true,
    ]);

    // Add Phase 1 & Phase 2 records to initial active Plan A
    $this->actingAs($owner)->postJson(route('dental.api.tooth-records.store', $patient), [
        'tooth_number' => 16,
        'procedure_id' => $proc->id,
        'status' => 'planned',
        'phase' => 1,
        'price' => 300,
    ])->assertCreated();

    $res2 = $this->actingAs($owner)->postJson(route('dental.api.tooth-records.store', $patient), [
        'tooth_number' => 21,
        'procedure_id' => $proc->id,
        'status' => 'planned',
        'phase' => 2,
        'price' => 500,
    ])->assertCreated();

    $planAId = $res2->json('state.plan.id');
    expect((float) $res2->json('state.plan.net_amount'))->toBe(800.0)
        ->and((float) $res2->json('state.phase_totals.1'))->toBe(300.0)
        ->and((float) $res2->json('state.phase_totals.2'))->toBe(500.0)
        ->and(DentalInstallment::forClinic($clinic)->where('treatment_plan_id', $planAId)->sum('total_amount'))->toEqual(800.0);

    // Clone Option A into Draft Option B
    $optBRes = $this->actingAs($owner)->postJson(route('dental.api.treatment-plans.store', $patient), [
        'title' => 'Premium Smile Option',
        'option_label' => 'Best',
        'clone_from_plan_id' => $planAId,
    ])->assertCreated();

    $planBId = $optBRes->json('plan.id');
    expect($optBRes->json('state.plan.status'))->toBe('draft')
        ->and($optBRes->json('state.records'))->toHaveCount(2)
        // Draft plan must NOT create billing installments
        ->and(DentalInstallment::forClinic($clinic)->where('treatment_plan_id', $planBId)->count())->toBe(0);

    // Add a Phase 3 cosmetic procedure to Draft Option B
    $addB = $this->actingAs($owner)->postJson(route('dental.api.tooth-records.store', $patient), [
        'tooth_number' => 11,
        'procedure_id' => $proc->id,
        'treatment_plan_id' => $planBId,
        'status' => 'planned',
        'phase' => 3,
        'price' => 600,
    ])->assertCreated();

    expect((float) $addB->json('state.plan.net_amount'))->toBe(1400.0)
        ->and(DentalInstallment::forClinic($clinic)->where('treatment_plan_id', $planBId)->count())->toBe(0);

    // Accept Option B -> Option A declined & unpaid installments removed, Option B ledger created at 1400
    $this->actingAs($owner)->postJson(route('dental.api.treatment-plans.accept', $planBId))
        ->assertOk()
        ->assertJsonPath('state.plan.is_accepted', true)
        ->assertJsonPath('state.plan.status', 'active');

    expect(DentalTreatmentPlan::find($planAId)->status)->toBe('declined')
        ->and(DentalInstallment::forClinic($clinic)->where('treatment_plan_id', $planAId)->count())->toBe(0)
        ->and((float) DentalInstallment::forClinic($clinic)->where('treatment_plan_id', $planBId)->sum('total_amount'))->toBe(1400.0)
        ->and(DentalToothRecord::where('treatment_plan_id', $planBId)->where('phase', 3)->exists())->toBeTrue();

    // Printable single phased plan & compare view return 200
    $this->actingAs($owner)->get(route('dental.chart.print-plan', [$patient, 'plan_id' => $planBId]))
        ->assertOk()
        ->assertSee(__('dental.print_plan.phase_3'));

    $this->actingAs($owner)->get(route('dental.chart.print-plan', [$patient, 'compare' => 1]))
        ->assertOk()
        ->assertSee(__('dental.print_plan.compare_title'))
        ->assertSee('Best');
});

it('tracks lab costs, lab payment status, clinic expenses, and monthly PnL in FinanceAndLabs', function () {
    $clinic = Hospital::factory()->dental()->create(['name' => 'Expenses Dental']);
    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Expenses Dental']);
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    // Collected revenue this month = 1200
    $inst = DentalInstallment::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'installment_number' => 1,
        'total_installments' => 1,
        'total_amount' => 1200,
        'paid_amount' => 1200,
        'status' => 'paid',
        'paid_at' => now(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $clinic->id,
        'dental_installment_id' => $inst->id,
        'patient_id' => $patient->id,
        'amount' => 1200,
        'entry_type' => 'payment',
        'payment_method' => 'cash',
        'collected_by' => $owner->id,
        'paid_at' => now(),
    ]);

    $foreignExpense = DentalExpense::create([
        'hospital_id' => $otherClinic->id,
        'category' => 'rent',
        'description' => 'Other Clinic Rent',
        'amount' => 5000,
        'payment_method' => 'bank_transfer',
        'expense_date' => today()->toDateString(),
    ]);

    $component = Livewire::actingAs($owner)
        ->test(FinanceAndLabs::class)
        ->set('labPatientId', (string) $patient->id)
        ->set('labMaterial', 'Emax Crown')
        ->set('labName', 'Elite Lab')
        ->set('labCost', '250')
        ->call('createLabOrder')
        ->assertHasNoErrors();

    $order = DentalLabOrder::forClinic($clinic)->firstOrFail();
    expect((float) $order->lab_cost)->toBe(250.0)
        ->and($order->lab_paid)->toBeFalse();

    $component->call('toggleLabPaid', $order->id);
    expect($order->fresh()->lab_paid)->toBeTrue()
        ->and($order->fresh()->lab_paid_at)->not->toBeNull();

    $component->call('openExpenseModal')
        ->set('expenseCategory', 'supplies')
        ->set('expenseDescription', 'Gloves & Masks')
        ->set('expenseVendor', 'Dental Depot')
        ->set('expenseAmount', '150')
        ->set('expenseMethod', 'card')
        ->set('expenseDate', today()->toDateString())
        ->call('createExpense')
        ->assertHasNoErrors()
        ->assertSee('Gloves & Masks')
        // Net profit = 1200 revenue - 250 lab cost - 150 expense = 800
        ->assertSee('800.00');

    // Cross-clinic expense delete is blocked
    expect(fn () => $component->call('deleteExpense', $foreignExpense->id))
        ->toThrow(ModelNotFoundException::class);

    $expense = DentalExpense::forClinic($clinic)->firstOrFail();
    $component->call('deleteExpense', $expense->id);
    expect(DentalExpense::find($expense->id))->toBeNull()
        ->and(DentalExpense::find($foreignExpense->id))->not->toBeNull();
});
