<?php

use App\Enums\Dental\DentalStaffRole;
use App\Models\Appointment;
use App\Models\Dental\DentalExpense;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Prescription;
use App\Models\User;
use App\Services\Dental\DentalAnalyticsService;
use App\Services\Dental\DentalTreatmentPlanService;
use App\Support\DentalClinicContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createP1ClinicOwner(string $name = 'P1 Dental'): array
{
    $clinic = Hospital::factory()->dental()->create(['name' => $name]);
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $doctor = Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true]);

    return [$clinic, $owner, $doctor];
}

it('creates associate dentist, hygienist, and dental assistant with correct role permissions and doctor lifecycle', function () {
    [$clinic, $owner, $ownerDoctor] = createP1ClinicOwner('Team Dental');
    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    // 1. Create Associate Dentist (creates Doctor profile)
    $this->actingAs($owner)->post(route('dental.staff.store'), [
        'name' => 'Dr. Associate',
        'email' => 'associate@medcura.test',
        'phone' => '+15551110001',
        'sub_user_role' => DentalStaffRole::AssociateDentist->value,
        'license_number' => 'LIC-ASSOC-99',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $associate = User::where('email', 'associate@medcura.test')->firstOrFail();
    $assocDoctor = Doctor::where('user_id', $associate->id)->firstOrFail();
    expect($assocDoctor->license_number)->toBe('LIC-ASSOC-99')
        ->and($assocDoctor->is_active)->toBeTrue();

    // 2. Create Hygienist (creates Doctor profile)
    $this->actingAs($owner)->post(route('dental.staff.store'), [
        'name' => 'Sara Hygienist',
        'email' => 'hygienist@medcura.test',
        'sub_user_role' => DentalStaffRole::Hygienist->value,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $hygienist = User::where('email', 'hygienist@medcura.test')->firstOrFail();
    expect(Doctor::where('user_id', $hygienist->id)->exists())->toBeTrue();

    // 3. Create Dental Assistant (NO Doctor profile)
    $this->actingAs($owner)->post(route('dental.staff.store'), [
        'name' => 'Omar Assistant',
        'email' => 'dental.assistant@medcura.test',
        'sub_user_role' => DentalStaffRole::DentalAssistant->value,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $dentalAssistant = User::where('email', 'dental.assistant@medcura.test')->firstOrFail();
    expect(Doctor::where('user_id', $dentalAssistant->id)->exists())->toBeFalse();

    // Clinic context resolves own Doctor profile for associate dentist
    $ctx = new DentalClinicContext($clinic);
    expect($ctx->resolveDoctorForUser($associate)?->id)->toBe($assocDoctor->id);

    // Associate dentist can access clinical, consents, recalls, but not finance/analytics/staff/settings
    $this->actingAs($associate)->get(route('dental.chart.show', $patient))->assertOk();
    $this->actingAs($associate)->get(route('dental.notes.index'))->assertOk();
    $this->actingAs($associate)->get(route('dental.consents.index', $patient))->assertOk();
    $this->actingAs($associate)->get(route('dental.recalls.index'))->assertOk();
    $this->actingAs($associate)->get(route('dental.finance.index'))->assertForbidden();
    $this->actingAs($associate)->get(route('dental.analytics.index'))->assertForbidden();
    $this->actingAs($associate)->get(route('dental.staff.index'))->assertForbidden();
    $this->actingAs($associate)->get(route('dental.procedures.index'))->assertForbidden();

    // Associate dentist prescribes under OWN user_id
    $this->actingAs($associate)->post(route('dental.prescriptions.store'), [
        'patient_id' => $patient->id,
        'medication_name' => 'Amoxicillin',
        'dosage' => '500mg',
        'frequency' => 'TID',
        'duration' => '7 days',
        'force_prescription' => '1',
    ])->assertRedirect();

    $rx = Prescription::where('patient_id', $patient->id)->latest('id')->firstOrFail();
    expect((int) $rx->doctor_id)->toBe((int) $associate->id);

    // Hygienist can chart and add notes, but cannot prescribe or delete Rx
    $this->actingAs($hygienist)->get(route('dental.chart.show', $patient))->assertOk();
    $this->actingAs($hygienist)->post(route('dental.prescriptions.store'), [
        'patient_id' => $patient->id,
        'medication_name' => 'Ibuprofen',
        'dosage' => '400mg',
        'frequency' => 'BID',
        'duration' => '3 days',
    ])->assertForbidden();
    $this->actingAs($hygienist)->delete(route('dental.prescriptions.destroy', $rx))->assertForbidden();

    // Dental Assistant can chart and view consents, cannot access finance/analytics/staff/settings/prescribe
    $this->actingAs($dentalAssistant)->get(route('dental.chart.show', $patient))->assertOk();
    $this->actingAs($dentalAssistant)->get(route('dental.consents.index', $patient))->assertOk();
    $this->actingAs($dentalAssistant)->get(route('dental.finance.index'))->assertForbidden();
    $this->actingAs($dentalAssistant)->get(route('dental.analytics.index'))->assertForbidden();

    // Legacy unknown role 'assistant' remains 403 everywhere
    $unknown = User::create([
        'name' => 'Unknown Role',
        'email' => 'unknown@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => 'assistant',
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $unknown->is_active = true;
    $unknown->save();
    $this->actingAs($unknown)->get(route('dental.today'))->assertForbidden();

    // Deactivating Associate Dentist deactivates Doctor profile and removes from clinicDoctors()
    $this->actingAs($owner)->patch(route('dental.staff.toggle', $associate))->assertRedirect();
    expect($associate->fresh()->is_active)->toBeFalse()
        ->and($assocDoctor->fresh()->is_active)->toBeFalse()
        ->and($ctx->clinicDoctors()->pluck('id')->all())->not->toContain($assocDoctor->id);
});

it('computes per-doctor analytics and clinic profit and loss with tenant isolation', function () {
    [$clinic, $owner, $ownerDoctor] = createP1ClinicOwner('PnL Dental');
    [$otherClinic, $otherOwner, $otherDoctor] = createP1ClinicOwner('Other PnL Dental');

    $assocUser = User::create([
        'name' => 'Dr. Nadia',
        'email' => 'nadia@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => DentalStaffRole::AssociateDentist->value,
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $assocUser->is_active = true;
    $assocUser->save();
    $assocDoctor = Doctor::factory()->create(['user_id' => $assocUser->id, 'is_active' => true]);

    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    $chart = app(DentalTreatmentPlanService::class)->getOrCreateChart($clinic, $patient, $owner->id);
    $proc = DentalProcedure::create([
        'hospital_id' => $clinic->id,
        'name_en' => 'Crown',
        'name_ar' => 'تاج',
        'category' => 'prosthodontics',
        'default_price' => 500,
        'color_code' => '#DE6262',
        'is_active' => true,
    ]);

    $ownerPlan = DentalTreatmentPlan::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'doctor_id' => $ownerDoctor->id,
        'title' => 'Owner Plan',
        'status' => 'active',
        'is_accepted' => true,
        'total_amount' => 1000,
        'discount_amount' => 0,
        'net_amount' => 1000,
    ]);

    $assocPlan = DentalTreatmentPlan::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'doctor_id' => $assocDoctor->id,
        'title' => 'Assoc Plan',
        'status' => 'draft',
        'is_accepted' => false,
        'total_amount' => 500,
        'discount_amount' => 0,
        'net_amount' => 500,
    ]);

    DentalToothRecord::create([
        'hospital_id' => $clinic->id,
        'dental_chart_id' => $chart->id,
        'treatment_plan_id' => $ownerPlan->id,
        'patient_id' => $patient->id,
        'doctor_id' => $ownerDoctor->id,
        'tooth_number' => 11,
        'procedure_id' => $proc->id,
        'procedure_name_snapshot' => 'Crown',
        'status' => 'completed',
        'price' => 1000,
        'completed_at' => now(),
    ]);

    DentalToothRecord::create([
        'hospital_id' => $clinic->id,
        'dental_chart_id' => $chart->id,
        'treatment_plan_id' => $assocPlan->id,
        'patient_id' => $patient->id,
        'doctor_id' => $assocDoctor->id,
        'tooth_number' => 21,
        'procedure_id' => $proc->id,
        'procedure_name_snapshot' => 'Crown',
        'status' => 'completed',
        'price' => 500,
        'completed_at' => now(),
    ]);

    Appointment::factory()->create([
        'doctor_id' => $ownerDoctor->id,
        'patient_id' => $patient->id,
        'appointment_date' => now()->subHours(2),
        'status' => 'completed',
    ]);
    Appointment::factory()->create([
        'doctor_id' => $assocDoctor->id,
        'patient_id' => $patient->id,
        'appointment_date' => now()->subHour(),
        'status' => 'no_show',
    ]);

    $inst = DentalInstallment::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'treatment_plan_id' => $ownerPlan->id,
        'installment_number' => 1,
        'total_installments' => 1,
        'total_amount' => 1000,
        'paid_amount' => 1000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $clinic->id,
        'dental_installment_id' => $inst->id,
        'patient_id' => $patient->id,
        'amount' => 1000,
        'entry_type' => 'payment',
        'payment_method' => 'cash',
        'collected_by' => $owner->id,
        'paid_at' => now(),
    ]);

    DentalLabOrder::create([
        'hospital_id' => $clinic->id,
        'patient_id' => $patient->id,
        'doctor_id' => $ownerDoctor->id,
        'material' => 'Zirconia',
        'lab_name' => 'Master Lab',
        'status' => 'sent',
        'lab_cost' => 180,
    ]);
    DentalExpense::create([
        'hospital_id' => $clinic->id,
        'category' => 'supplies',
        'description' => 'Composite kit',
        'amount' => 120,
        'payment_method' => 'card',
        'expense_date' => today()->toDateString(),
        'recorded_by' => $owner->id,
    ]);

    // Noise in other clinic must be excluded
    DentalExpense::create([
        'hospital_id' => $otherClinic->id,
        'category' => 'rent',
        'description' => 'Other rent',
        'amount' => 9999,
        'payment_method' => 'bank_transfer',
        'expense_date' => today()->toDateString(),
        'recorded_by' => $otherOwner->id,
    ]);

    $summary = app(DentalAnalyticsService::class)->summary(
        $clinic,
        today()->subDays(7),
        today()->addDay()
    );

    expect($summary['revenue'])->toBe(1000.0)
        ->and($summary['lab_costs_total'])->toBe(180.0)
        ->and($summary['expenses_total'])->toBe(120.0)
        ->and($summary['net_profit'])->toBe(700.0)
        ->and($summary['doctor_performance'])->toHaveCount(2);

    $ownerRow = collect($summary['doctor_performance'])->firstWhere('doctor_id', $ownerDoctor->id);
    $assocRow = collect($summary['doctor_performance'])->firstWhere('doctor_id', $assocDoctor->id);

    expect($ownerRow['production_value'])->toBe(1000.0)
        ->and($ownerRow['appointments_completed'])->toBe(1)
        ->and($ownerRow['acceptance_rate'])->toBe(100.0)
        ->and($assocRow['production_value'])->toBe(500.0)
        ->and($assocRow['no_shows'])->toBe(1)
        ->and($assocRow['acceptance_rate'])->toBe(0.0);

    $this->actingAs($owner)
        ->get(route('dental.analytics.index', ['range' => 7]))
        ->assertOk()
        ->assertSee('700.00')
        ->assertSee('Dr. Nadia');
});
