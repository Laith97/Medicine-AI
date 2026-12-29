<?php

use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\User;

function setupPricingClinic(): array
{
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create(['role' => 'patient', 'hospital_id' => $clinic->id, 'primary_doctor_id' => $doctorUser->id]);
    $procedures = DentalProcedure::forClinic($clinic)->get();

    return compact('clinic', 'doctorUser', 'doctor', 'patient', 'procedures');
}

it('recalculates treatment plan total and net amount when tooth records are added, updated, and deleted', function () {
    $ctx = setupPricingClinic();
    $proc1 = $ctx['procedures']->first();
    $proc2 = $ctx['procedures']->last();

    // Add first procedure ($150)
    $res1 = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-records.store', $ctx['patient']), [
            'tooth_number' => 21,
            'procedure_id' => $proc1->id,
            'price' => 150,
            'shade' => 'A2',
            'status' => 'planned',
        ])->assertCreated();

    expect((float) $res1->json('state.plan.total_amount'))->toBe(150.0);
    $rec1Id = $res1->json('record.id');

    // Add second procedure ($350)
    $res2 = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-records.store', $ctx['patient']), [
            'tooth_number' => 36,
            'procedure_id' => $proc2->id,
            'price' => 350,
            'status' => 'planned',
        ])->assertCreated();

    expect((float) $res2->json('state.plan.total_amount'))->toBe(500.0);

    // Apply discount ($50) -> net $450
    $discRes = $this->actingAs($ctx['doctorUser'])
        ->patchJson(route('dental.api.chart.settings', $ctx['patient']), [
            'discount_amount' => 50,
        ])->assertOk();

    expect((float) $discRes->json('state.plan.net_amount'))->toBe(450.0);

    // Delete first record -> total $350, net $300
    $delRes = $this->actingAs($ctx['doctorUser'])
        ->deleteJson(route('dental.api.tooth-records.destroy', DentalToothRecord::findOrFail($rec1Id)))
        ->assertOk();

    expect((float) $delRes->json('state.plan.total_amount'))->toBe(350.0);
    expect((float) $delRes->json('state.plan.net_amount'))->toBe(300.0);
});

it('atomically applies voice-to-chart extraction to teeth, allergies, and lab orders', function () {
    $ctx = setupPricingClinic();
    $crown = $ctx['procedures']->firstWhere('name_en', 'Zirconia Crown') ?? $ctx['procedures']->first();
    $rct = $ctx['procedures']->firstWhere('name_en', 'Root Canal Treatment') ?? $ctx['procedures']->last();

    $applyRes = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.voice-chart.apply', $ctx['patient']), [
            'teeth_actions' => [
                [
                    'tooth_number' => 21,
                    'procedure_id' => $crown->id,
                    'price' => 350,
                    'shade' => 'A2',
                    'status' => 'planned',
                ],
                [
                    'tooth_number' => 36,
                    'procedure_id' => $rct->id,
                    'price' => 180,
                    'status' => 'in_progress',
                ],
            ],
            'allergies' => ['Penicillin'],
            'lab_order_draft' => [
                'tooth_number' => 21,
                'material' => 'Zirconia',
                'shade' => 'A2',
                'lab_name' => 'Smile Craft Lab',
            ],
        ])->assertOk();

    expect($applyRes->json('applied.created_records_count'))->toBe(2);
    expect($applyRes->json('applied.added_allergies'))->toContain('Penicillin');
    expect($applyRes->json('applied.lab_order.public_token'))->not->toBeEmpty();

    $plan = DentalTreatmentPlan::forClinic($ctx['clinic'])->where('patient_id', $ctx['patient']->id)->firstOrFail();
    expect((float) $plan->total_amount)->toBe(530.0);

    $pd = PatientData::where('assigned_patient_id', $ctx['patient']->id)->latest('id')->firstOrFail();
    expect($pd->allergies)->toContain('Penicillin');

    expect(DentalLabOrder::forClinic($ctx['clinic'])->where('tooth_number', 21)->exists())->toBeTrue();
});

it('auto-reconciles installments on plan edits and reflects discount on patient profile', function () {
    $ctx = setupPricingClinic();
    $proc = $ctx['procedures']->first();

    // Add $400 procedure -> auto-creates installment for $400
    $recId = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-records.store', $ctx['patient']), [
            'tooth_number' => 11,
            'procedure_id' => $proc->id,
            'price' => 400,
            'status' => 'planned',
        ])->assertCreated()->json('record.id');

    $insts = DentalInstallment::forClinic($ctx['clinic'])
        ->where('patient_id', $ctx['patient']->id)
        ->get();
    expect($insts)->toHaveCount(1);
    expect((float) $insts->first()->total_amount)->toBe(400.0);

    // Apply $100 discount -> net $300, installment auto-reconciled to $300
    $this->actingAs($ctx['doctorUser'])
        ->patchJson(route('dental.api.chart.settings', $ctx['patient']), [
            'discount_amount' => 100,
        ])->assertOk();

    $instAfterDiscount = DentalInstallment::forClinic($ctx['clinic'])
        ->where('patient_id', $ctx['patient']->id)
        ->firstOrFail();
    expect((float) $instAfterDiscount->total_amount)->toBe(300.0);

    // Patient profile totalPlanned uses discounted net amount ($300)
    $this->actingAs($ctx['doctorUser'])
        ->get(route('dental.patients.show', $ctx['patient']))
        ->assertOk()
        ->assertViewHas('totalPlanned', 300.0);

    // Delete only tooth record -> net $0, unpaid installment cleaned up
    $this->actingAs($ctx['doctorUser'])
        ->deleteJson(route('dental.api.tooth-records.destroy', DentalToothRecord::findOrFail($recId)))
        ->assertOk();

    expect(DentalInstallment::forClinic($ctx['clinic'])
        ->where('patient_id', $ctx['patient']->id)
        ->count())->toBe(0);
});

it('links voice lab order to the matching tooth record and validates FDI tooth numbers', function () {
    $ctx = setupPricingClinic();
    $crown = $ctx['procedures']->firstWhere('name_en', 'Zirconia Crown') ?? $ctx['procedures']->first();
    $rct = $ctx['procedures']->firstWhere('name_en', 'Root Canal Treatment') ?? $ctx['procedures']->last();

    // Put tooth 36 FIRST and tooth 21 SECOND; lab_order_draft targets 21
    $applyRes = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.voice-chart.apply', $ctx['patient']), [
            'teeth_actions' => [
                ['tooth_number' => 36, 'procedure_id' => $rct->id, 'price' => 180, 'status' => 'planned'],
                ['tooth_number' => 21, 'procedure_id' => $crown->id, 'price' => 350, 'shade' => 'A2', 'status' => 'planned'],
            ],
            'lab_order_draft' => [
                'tooth_number' => 21,
                'material' => 'Zirconia',
                'shade' => 'A2',
                'lab_whatsapp' => '+966500001122',
            ],
        ])->assertOk();

    expect($applyRes->json('applied.lab_order.whatsapp_url'))->toContain('wa.me/');

    $record21 = DentalToothRecord::forClinic($ctx['clinic'])
        ->where('patient_id', $ctx['patient']->id)
        ->where('tooth_number', 21)
        ->firstOrFail();

    $labOrder = DentalLabOrder::forClinic($ctx['clinic'])
        ->where('patient_id', $ctx['patient']->id)
        ->firstOrFail();

    expect($labOrder->tooth_record_id)->toBe($record21->id);

    // Invalid FDI tooth numbers rejected on chart lab order store
    $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.lab-orders.store', $ctx['patient']), [
            'tooth_number' => 999,
            'material' => 'Zirconia',
            'lab_name' => 'Test Lab',
        ])->assertUnprocessable();

    $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.lab-orders.store', $ctx['patient']), [
            'tooth_number' => 19,
            'material' => 'Zirconia',
            'lab_name' => 'Test Lab',
        ])->assertUnprocessable();
});
