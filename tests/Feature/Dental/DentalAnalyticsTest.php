<?php

use App\Livewire\Dental\AppointmentBoard;
use App\Livewire\Dental\FinanceAndLabs;
use App\Models\Appointment;
use App\Models\Dental\DentalChart;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalAnalyticsService;
use App\Services\Dental\DentalTreatmentPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Analytics Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->doctorUser->id,
    ]);
});

it('computes clinic analytics for the selected period', function () {
    $scaling = DentalProcedure::create([
        'hospital_id' => $this->clinic->id,
        'name_en' => 'Scaling',
        'name_ar' => 'تنظيف',
        'category' => 'general',
        'default_price' => 50,
        'color_code' => '#DE6262',
        'is_active' => true,
    ]);

    // Payment event 150 on a partial installment (remaining 350)
    $partial = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 500,
        'paid_amount' => 150,
        'status' => 'partial',
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $partial->id,
        'patient_id' => $this->patient->id,
        'amount' => 150,
        'payment_method' => 'cash',
        'paid_at' => now(),
    ]);

    // Legacy paid installment without payment rows counts as revenue 200
    DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 200,
        'paid_amount' => 200,
        'status' => 'paid',
        'paid_at' => now(),
        'due_date' => now()->toDateString(),
    ]);

    // Pending installment adds 300 outstanding
    DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 300,
        'paid_amount' => 0,
        'status' => 'pending',
        'due_date' => now()->toDateString(),
    ]);

    // Payment outside the 7-day window is excluded (75)
    $old = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 75,
        'paid_amount' => 75,
        'status' => 'paid',
        'due_date' => now()->subDays(40)->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $old->id,
        'patient_id' => $this->patient->id,
        'amount' => 75,
        'payment_method' => 'cash',
        'paid_at' => now()->subDays(40),
    ]);

    // Other clinic payment is excluded (999)
    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Analytics Dental']);
    $otherPatient = User::factory()->create(['role' => 'patient', 'hospital_id' => $otherClinic->id]);
    $otherInst = DentalInstallment::create([
        'hospital_id' => $otherClinic->id,
        'patient_id' => $otherPatient->id,
        'total_amount' => 999,
        'paid_amount' => 999,
        'status' => 'paid',
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $otherClinic->id,
        'dental_installment_id' => $otherInst->id,
        'patient_id' => $otherPatient->id,
        'amount' => 999,
        'payment_method' => 'cash',
        'paid_at' => now(),
    ]);

    // Completed treatments: 2 Scaling records (50 each); planned Filling not counted
    $chart = DentalChart::create(['hospital_id' => $this->clinic->id, 'patient_id' => $this->patient->id]);
    foreach ([16, 17] as $tooth) {
        DentalToothRecord::create([
            'hospital_id' => $this->clinic->id,
            'dental_chart_id' => $chart->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'tooth_number' => $tooth,
            'procedure_id' => $scaling->id,
            'status' => 'completed',
            'price' => 50,
            'completed_at' => now(),
        ]);
    }
    DentalToothRecord::create([
        'hospital_id' => $this->clinic->id,
        'dental_chart_id' => $chart->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'tooth_number' => 18,
        'procedure_id' => $scaling->id,
        'status' => 'planned',
        'price' => 200,
    ]);

    // Today's appointments: 2 completed, 1 confirmed, 1 no_show => no-show rate 25
    foreach (['completed', 'completed', 'confirmed', 'no_show'] as $i => $status) {
        Appointment::create([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
            'appointment_date' => now()->setTime(9 + $i, 0),
            'appointment_end' => now()->setTime(9 + $i, 30),
            'status' => $status,
            'appointment_type' => 'in_person',
            'is_verified' => true,
            'reminder_sent' => false,
            'follow_up_required' => false,
            'prescription_given' => false,
        ]);
    }
    // Appointment 10 days ago is outside the 7-day window
    Appointment::create([
        'doctor_id' => $this->doctor->id,
        'patient_id' => $this->patient->id,
        'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
        'appointment_date' => now()->subDays(10),
        'appointment_end' => now()->subDays(10)->addMinutes(30),
        'status' => 'cancelled',
        'appointment_type' => 'in_person',
        'is_verified' => true,
        'reminder_sent' => false,
        'follow_up_required' => false,
        'prescription_given' => false,
    ]);

    // New patient 10 days ago is excluded; today's patient counts as 1
    $oldPatient = User::factory()->create(['role' => 'patient', 'hospital_id' => $this->clinic->id]);
    $oldPatient->forceFill(['created_at' => now()->subDays(10)])->save();

    // Open lab order counts; ready order does not
    DentalLabOrder::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'material' => 'Zirconia',
        'lab_name' => 'Lab A',
        'public_token' => (string) Str::uuid(),
        'status' => 'sent',
    ]);
    DentalLabOrder::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'material' => 'E-max',
        'lab_name' => 'Lab A',
        'public_token' => (string) Str::uuid(),
        'status' => 'ready',
    ]);

    $from = now()->startOfDay()->subDays(6);
    $to = now()->startOfDay()->addDay();

    $summary = app(DentalAnalyticsService::class)->summary($this->clinic, $from, $to);

    expect($summary['revenue'])->toBe(350.0)
        ->and($summary['outstanding'])->toBe(650.0)
        ->and($summary['treatments_completed'])->toBe(2)
        ->and($summary['appointment_counts'])->toBe([
            'pending' => 0, 'confirmed' => 1, 'checked_in' => 0,
            'completed' => 2, 'cancelled' => 0, 'no_show' => 1,
        ])
        ->and($summary['no_show_rate'])->toBe(33.3)
        ->and($summary['new_patients'])->toBe(1)
        ->and($summary['top_procedures'])->toBe([
            ['name' => 'Scaling', 'count' => 2, 'revenue' => 100.0],
        ])
        ->and($summary['lab_orders_open'])->toBe(1);
});

it('returns zeros for an empty clinic and enforces the date boundary', function () {
    $empty = Hospital::factory()->dental()->create(['name' => 'Empty Dental']);
    $summary = app(DentalAnalyticsService::class)->summary(
        $empty,
        now()->startOfDay(),
        now()->startOfDay()->addDay()
    );

    expect($summary['revenue'])->toBe(0.0)
        ->and($summary['outstanding'])->toBe(0.0)
        ->and($summary['treatments_completed'])->toBe(0)
        ->and($summary['no_show_rate'])->toBe(0.0)
        ->and($summary['new_patients'])->toBe(0)
        ->and($summary['top_procedures'])->toBe([])
        ->and($summary['lab_orders_open'])->toBe(0)
        ->and($summary['appointment_counts']['completed'])->toBe(0);

    // Payment at $from is included; payment at $to is excluded.
    $inst = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 300,
        'paid_amount' => 300,
        'status' => 'paid',
        'due_date' => now()->toDateString(),
    ]);
    $atFrom = now()->startOfDay();
    $atTo = $atFrom->copy()->addDay();
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $inst->id,
        'patient_id' => $this->patient->id,
        'amount' => 100,
        'payment_method' => 'cash',
        'paid_at' => $atFrom,
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $inst->id,
        'patient_id' => $this->patient->id,
        'amount' => 200,
        'payment_method' => 'cash',
        'paid_at' => $atTo,
    ]);

    $bounded = app(DentalAnalyticsService::class)->summary($this->clinic, $atFrom, $atTo);
    expect($bounded['revenue'])->toBe(100.0);
});

it('shows analytics to the owner only', function () {
    $receptionist = User::create([
        'name' => 'Desk Analytics',
        'email' => 'desk.analytics@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'parent_user_id' => $this->doctorUser->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $this->clinic->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->doctorUser)
        ->get(route('dental.analytics.index', ['range' => 7]))
        ->assertOk()
        ->assertSee(__('dental.analytics.title'));

    $this->actingAs($receptionist)
        ->get(route('dental.analytics.index'))
        ->assertForbidden();
});

it('preserves legacy paid amount revenue after a later payment is collected', function () {
    $legacy = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 500,
        'paid_amount' => 150,
        'status' => 'partial',
        'paid_at' => now()->subDays(40),
        'due_date' => now()->subDays(40)->toDateString(),
    ]);

    $service = app(DentalAnalyticsService::class);
    $oldFrom = now()->startOfDay()->subDays(46);
    $oldTo = now()->startOfDay()->subDays(39);
    $todayFrom = now()->startOfDay();
    $todayTo = $todayFrom->copy()->addDay();

    expect($service->revenue($this->clinic, $oldFrom, $oldTo))->toBe(150.0)
        ->and($service->revenue($this->clinic, $todayFrom, $todayTo))->toBe(0.0);

    app(DentalTreatmentPlanService::class)->collectPayment($legacy, 350.0, 'cash', $this->doctorUser);

    expect($service->revenue($this->clinic, $oldFrom, $oldTo))->toBe(150.0)
        ->and($service->revenue($this->clinic, $todayFrom, $todayTo))->toBe(350.0)
        ->and((float) $legacy->fresh()->paid_amount)->toBe(500.0);
});

it('attributes top procedures to completed_at and nets treatment plan discounts', function () {
    $scaling = DentalProcedure::create([
        'hospital_id' => $this->clinic->id,
        'name_en' => 'Scaling',
        'name_ar' => 'تنظيف',
        'category' => 'general',
        'default_price' => 50,
        'color_code' => '#DE6262',
        'is_active' => true,
    ]);

    $plan = DentalTreatmentPlan::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'title' => 'Discounted Plan',
        'status' => 'active',
        'total_amount' => 200,
        'discount_amount' => 50,
        'net_amount' => 150,
    ]);

    $chart = DentalChart::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
    ]);

    foreach ([16, 17] as $tooth) {
        $record = DentalToothRecord::create([
            'hospital_id' => $this->clinic->id,
            'dental_chart_id' => $chart->id,
            'treatment_plan_id' => $plan->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'tooth_number' => $tooth,
            'procedure_id' => $scaling->id,
            'status' => 'completed',
            'price' => 100,
            'completed_at' => now(),
        ]);
        $record->forceFill(['created_at' => now()->subDays(40)])->save();
    }

    $from = now()->startOfDay()->subDays(6);
    $to = now()->startOfDay()->addDay();
    $summary = app(DentalAnalyticsService::class)->summary($this->clinic, $from, $to);

    expect($summary['treatments_completed'])->toBe(2)
        ->and($summary['top_procedures'])->toBe([
            ['name' => 'Scaling', 'count' => 2, 'revenue' => 150.0],
        ]);
});

it('computes no-show rate from eligible statuses and supports dental no_show transitions', function () {
    $statuses = ['no_show', 'completed', 'cancelled', 'cancelled', 'cancelled', 'confirmed', 'confirmed'];
    foreach ($statuses as $i => $status) {
        Appointment::create([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
            'appointment_date' => now()->setTime(9 + $i, 0),
            'appointment_end' => now()->setTime(9 + $i, 30),
            'status' => $status,
            'appointment_type' => 'in_person',
            'is_verified' => true,
            'reminder_sent' => false,
            'follow_up_required' => false,
            'prescription_given' => false,
        ]);
    }

    $from = now()->startOfDay();
    $to = $from->copy()->addDay();
    $service = app(DentalAnalyticsService::class);

    // 1 no-show / (1 no-show + 1 completed) = 50%; cancelled and confirmed excluded.
    expect($service->summary($this->clinic, $from, $to)['no_show_rate'])->toBe(50.0);

    Appointment::create([
        'doctor_id' => $this->doctor->id,
        'patient_id' => $this->patient->id,
        'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
        'appointment_date' => now()->setTime(23, 0),
        'appointment_end' => now()->setTime(23, 30),
        'status' => 'confirmed',
        'appointment_type' => 'in_person',
        'is_verified' => true,
        'reminder_sent' => false,
        'follow_up_required' => false,
        'prescription_given' => false,
    ]);

    expect($service->summary($this->clinic, $from, $to)['no_show_rate'])->toBe(50.0);

    $pending = Appointment::create([
        'doctor_id' => $this->doctor->id,
        'patient_id' => $this->patient->id,
        'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
        'appointment_date' => now()->setTime(12, 0),
        'appointment_end' => now()->setTime(12, 30),
        'status' => 'pending',
        'appointment_type' => 'in_person',
        'is_verified' => true,
        'reminder_sent' => false,
        'follow_up_required' => false,
        'prescription_given' => false,
    ]);

    Livewire::actingAs($this->doctorUser)
        ->test(AppointmentBoard::class)
        ->call('updateStatus', $pending->id, 'no_show');

    expect($pending->fresh()->status)->toBe('no_show')
        ->and($service->summary($this->clinic, $from, $to)['no_show_rate'])->toBe(66.7);
});

it('uses a shared clamped outstanding ledger definition across analytics, finance and patients', function () {
    // Paid residual (60), overpaid partial (0), pending (300) => 360 outstanding.
    DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 100,
        'paid_amount' => 40,
        'status' => 'paid',
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 100,
        'paid_amount' => 120,
        'status' => 'partial',
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 300,
        'paid_amount' => 0,
        'status' => 'pending',
        'due_date' => now()->toDateString(),
    ]);

    $from = now()->startOfDay();
    $to = $from->copy()->addDay();
    $summary = app(DentalAnalyticsService::class)->summary($this->clinic, $from, $to);

    expect($summary['outstanding'])->toBe(360.0)
        ->and(DentalInstallment::outstandingTotal($this->clinic))->toBe(360.0);

    Livewire::actingAs($this->doctorUser)
        ->test(FinanceAndLabs::class)
        ->assertViewHas('totalOutstanding', 360.0);

    $this->actingAs($this->doctorUser)
        ->get(route('dental.patients.show', $this->patient))
        ->assertOk()
        ->assertSee('360.00');

    DB::flushQueryLog();
    DB::enableQueryLog();
    DentalInstallment::outstandingTotal($this->clinic);
    $log = DB::getQueryLog();
    DB::disableQueryLog();

    expect($log)->toHaveCount(1);
});
