<?php

use App\Enums\Dental\DentalStaffRole;
use App\Livewire\Dental\AppointmentBoard;
use App\Models\Appointment;
use App\Models\Dental\DentalChair;
use App\Models\Dental\DentalCreditNote;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalInsuranceClaim;
use App\Models\Dental\DentalMedicalHistory;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalPayerPlan;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalRecallLog;
use App\Models\Dental\DentalRxTemplate;
use App\Models\Dental\DentalSpecialtySheet;
use App\Models\Dental\DentalSterilizationLog;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Doctor;
use App\Models\DoctorNote;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\User;
use App\Services\Dental\DentalAnalyticsService;
use App\Services\Dental\DentalReminderService;
use App\Services\Dental\DentalTreatmentPlanService;
use App\Services\SmsService;
use App\Support\DentalClinicContext;
use App\Support\DentalConsentTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeReviewClinic(string $name = 'Review Dental', array $overrides = []): array
{
    $clinic = Hospital::factory()->dental()->create(array_merge(['name' => $name], $overrides));
    $owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $doctor = Doctor::factory()->create(['user_id' => $owner->id, 'is_active' => true, 'license_number' => 'LIC-'.$clinic->id.'-'.uniqid()]);
    $patient = User::factory()->create([
        'name' => 'Review Patient',
        'phone' => '+15551234567',
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);
    $proc = DentalProcedure::create([
        'hospital_id' => $clinic->id,
        'name_en' => 'Review Crown',
        'name_ar' => 'تاج مراجعة',
        'category' => 'prosthodontics',
        'default_price' => 100,
        'color_code' => '#DE6262',
        'is_active' => true,
    ]);

    return [$clinic, $owner, $doctor, $patient, $proc];
}

it('preserves payment audit history on full refunds and creates credit notes', function () {
    [$clinic, $owner, $doctor, $patient, $proc] = makeReviewClinic('Refund Audit Dental');
    $service = app(DentalTreatmentPlanService::class);

    $res = $this->actingAs($owner)->postJson(route('dental.api.tooth-records.store', $patient), [
        'tooth_number' => 16,
        'procedure_id' => $proc->id,
        'status' => 'planned',
        'price' => 100,
    ])->assertCreated();

    $planId = $res->json('state.plan.id');
    $plan = DentalTreatmentPlan::findOrFail($planId);
    $installment = DentalInstallment::forClinic($clinic)->where('treatment_plan_id', $plan->id)->firstOrFail();
    expect($installment->payment_token)->not->toBeEmpty();

    $paid = $service->collectPayment($installment, 100.0, 'digital_wallet', $owner, 'Wallet payment');
    expect($paid->status)->toBe('paid');

    $refunded = $service->refundPayment($paid->fresh(), 100.0, 'digital_wallet', $owner, 'Full cancellation');
    expect((float) $refunded->paid_amount)->toBe(0.0)
        ->and($refunded->status)->toBe('pending');

    $creditNote = DentalCreditNote::forClinic($clinic)->firstOrFail();
    expect($creditNote->credit_note_number)->toStartWith('CN-')
        ->and((float) $creditNote->amount)->toBe(100.0)
        ->and($creditNote->credit_note_number)->not->toBeEmpty();

    // Re-syncing installments after full refund must not cascade-delete the original audit rows.
    $service->syncInstallments($plan, 2);

    expect(DentalInstallment::find($installment->id))->not->toBeNull()
        ->and(DentalInstallmentPayment::where('dental_installment_id', $installment->id)->count())->toBe(2);

    $this->actingAs($owner)
        ->get(route('dental.credit-notes.pdf', $creditNote))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Public payment link page shows remaining balance.
    $linkPage = $this->get(route('dental.pay.show', ['token' => $installment->fresh()->payment_token]));
    $linkPage->assertOk()->assertSee('Review Patient');
});

it('excludes VAT from production analytics, prints tax, and keeps draft plan edits isolated', function () {
    [$clinic, $owner, $doctor, $patient, $proc] = makeReviewClinic('Tax Draft Dental', ['tax_rate' => 10.00]);
    $doctor->update(['dental_commission_rate' => 25]);

    $res = $this->actingAs($owner)->postJson(route('dental.api.tooth-records.store', $patient), [
        'tooth_number' => 16,
        'procedure_id' => $proc->id,
        'status' => 'planned',
        'price' => 100,
    ])->assertCreated();

    $plan = DentalTreatmentPlan::findOrFail($res->json('state.plan.id'));
    $recordId = $res->json('record.id');

    expect((float) $plan->total_amount)->toBe(100.0)
        ->and((float) $plan->tax_amount)->toBe(10.0)
        ->and((float) $plan->net_amount)->toBe(110.0);

    // Complete the procedure and collect payment on active plan
    $this->actingAs($owner)->putJson(route('dental.api.tooth-records.update', $recordId), ['status' => 'completed'])->assertOk();
    $installment = DentalInstallment::forClinic($clinic)->where('treatment_plan_id', $plan->id)->firstOrFail();
    app(DentalTreatmentPlanService::class)->collectPayment($installment, 110.0, 'cash', $owner);

    $summary = app(DentalAnalyticsService::class)->summary($clinic, now()->startOfDay(), now()->startOfDay()->addDay());
    $ownerRow = collect($summary['doctor_performance'])->firstWhere('doctor_id', $doctor->id);
    expect($ownerRow['production_value'])->toBe(100.0)
        ->and($ownerRow['collections_value'])->toBe(110.0)
        ->and($ownerRow['commission_value'])->toBe(25.0)
        ->and($summary['top_procedures'][0]['revenue'])->toBe(100.0);

    // Print treatment plan displays Tax / VAT line
    $this->actingAs($owner)
        ->get(route('dental.chart.print-plan', ['patient' => $patient, 'plan_id' => $plan->id]))
        ->assertOk()
        ->assertSee('Tax / VAT')
        ->assertSee('10.00');

    // Create alternative draft plan option and edit discount on draft without mutating active plan
    $opt = $this->actingAs($owner)->postJson(route('dental.api.treatment-plans.store', $patient), [
        'title' => 'Draft Alternative',
        'option_label' => 'Draft Alt',
        'clone_from_plan_id' => $plan->id,
    ])->assertCreated();
    $draftId = $opt->json('plan.id');

    $this->actingAs($owner)->patchJson(route('dental.api.chart.settings', $patient), [
        'plan_id' => $draftId,
        'discount_amount' => 25,
    ])->assertOk();

    expect((float) $plan->fresh()->discount_amount)->toBe(0.0)
        ->and((float) DentalTreatmentPlan::findOrFail($draftId)->discount_amount)->toBe(25.0);

    $this->actingAs($owner)->postJson(route('dental.api.treatment-plan.sync-installments', $patient), [
        'installment_count' => 2,
        'plan_id' => $draftId,
    ])->assertStatus(422);

    // Analytics custom date range & doctors CSV export
    $this->actingAs($owner)
        ->get(route('dental.analytics.index', [
            'from' => now()->subDays(5)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee(now()->subDays(5)->toDateString())
        ->assertSee('25.0%');

    $csv = $this->actingAs($owner)
        ->get(route('dental.finance.export', [
            'type' => 'doctors',
            'from' => now()->subDays(5)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertOk()
        ->streamedContent();
    expect($csv)->toContain($owner->name)->toContain('25.00');
});

it('protects P1/P2 clinical authors on staff delete and hides Rx forms for non-prescribers', function () {
    [$clinic, $owner, $doctor, $patient] = makeReviewClinic('Staff Guard Dental');

    $staff = User::create([
        'name' => 'Sterile Tech',
        'email' => 'sterile.review@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => DentalStaffRole::DentalAssistant->value,
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $staff->is_active = true;
    $staff->save();

    DentalSterilizationLog::create([
        'hospital_id' => $clinic->id,
        'autoclave_name' => 'Autoclave A',
        'cycle_number' => 'CYC-GUARD-1',
        'cycle_type' => 'class_b',
        'temperature_c' => 134,
        'pressure_bar' => 2.1,
        'duration_minutes' => 18,
        'chemical_indicator' => 'pass',
        'biological_indicator' => 'pass',
        'load_contents' => 'Kit A',
        'status' => 'passed',
        'operator_id' => $staff->id,
        'sterilized_at' => now(),
    ]);

    $this->actingAs($owner)->delete(route('dental.staff.destroy', $staff))->assertRedirect();
    expect(User::find($staff->id))->not->toBeNull()
        ->and($staff->fresh()->is_active)->toBeFalse();

    // Prescriber UI gating
    $rx = Prescription::create([
        'doctor_id' => $owner->id,
        'patient_id' => $patient->id,
        'medication_name' => 'Ibuprofen',
        'dosage' => '400mg',
        'frequency' => 'TID',
        'duration' => '3 days',
        'generic_allowed' => true,
    ]);

    $hygienist = User::create([
        'name' => 'Hygienist Review',
        'email' => 'hygienist.review@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => DentalStaffRole::Hygienist->value,
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $hygienist->is_active = true;
    $hygienist->save();
    Doctor::factory()->create(['user_id' => $hygienist->id, 'is_active' => true, 'license_number' => 'LIC-HYG-'.uniqid()]);

    $this->actingAs($owner)->get(route('dental.prescriptions.index'))
        ->assertOk()
        ->assertSee('name="medication_name"', false);

    $this->actingAs($hygienist)->get(route('dental.prescriptions.index'))
        ->assertOk()
        ->assertSee(__('dental.prescriptions.prescribe_restricted'))
        ->assertDontSee('name="medication_name"', false)
        ->assertDontSee('action="'.route('dental.prescriptions.destroy', $rx).'"', false);
});

it('supports chair conflict checks, prescription templates, payer plans, pre-auth, and shareable medical intake', function () {
    [$clinic, $owner, $doctor, $patient] = makeReviewClinic('Clinic Features Dental');
    $patient2 = User::factory()->create([
        'name' => 'Second Patient',
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $owner->id,
    ]);

    // 1. Chairs CRUD + conflict check
    $this->actingAs($owner)->post(route('dental.availability.chairs.store'), [
        'name' => 'Chair #1',
        'code' => 'CH1',
    ])->assertRedirect();
    $chair = DentalChair::forClinic($clinic)->firstOrFail();

    $date = now()->addDays(2)->toDateString();
    Livewire::actingAs($owner)
        ->test(AppointmentBoard::class)
        ->set('selectedDate', $date)
        ->set('newPatientId', (string) $patient->id)
        ->set('newDoctorId', (string) $doctor->id)
        ->set('newChairId', (string) $chair->id)
        ->set('newTime', '10:00')
        ->set('newDuration', 30)
        ->call('createAppointment')
        ->assertHasNoErrors();

    Livewire::actingAs($owner)
        ->test(AppointmentBoard::class)
        ->set('selectedDate', $date)
        ->set('newPatientId', (string) $patient2->id)
        ->set('newDoctorId', (string) $doctor->id)
        ->set('newChairId', (string) $chair->id)
        ->set('newTime', '10:15')
        ->set('newDuration', 30)
        ->call('createAppointment')
        ->assertHasErrors(['newChairId']);

    // 2. Built-in & custom Rx templates + multi-item store
    $this->actingAs($owner)->post(route('dental.prescriptions.store'), [
        'patient_id' => $patient->id,
        'template_key' => 'post_extraction',
        'force_prescription' => '1',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect(Prescription::where('patient_id', $patient->id)->count())->toBe(3);

    $this->actingAs($owner)->post(route('dental.prescriptions.templates.store'), [
        'name' => 'Custom Kit',
        'category' => 'General',
        'items' => [[
            'medication_name' => 'Paracetamol',
            'dosage' => '500mg',
            'frequency' => 'QID',
            'duration' => '3 days',
        ]],
    ])->assertRedirect();
    $customTpl = DentalRxTemplate::forClinic($clinic)->firstOrFail();
    expect($customTpl->name)->toBe('Custom Kit');

    // 3. Payer plans, coverage limits, pre-auth
    $this->actingAs($owner)->post(route('dental.claims.payer-plans.store'), [
        'name' => 'Bupa Gold',
        'payer_code' => 'BUPA',
        'default_coverage_pct' => 80,
        'annual_max_limit' => 300,
    ])->assertRedirect();
    $payerPlan = DentalPayerPlan::forClinic($clinic)->firstOrFail();

    $this->actingAs($owner)->post(route('dental.claims.store'), [
        'patient_id' => $patient->id,
        'payer_plan_id' => $payerPlan->id,
        'policy_number' => 'POL-REV-1',
        'coinsurance_pct' => 20,
        'coverage_limit' => 300,
        'pre_auth_number' => 'PA-100',
        'pre_auth_status' => 'pending',
        'items' => [[
            'tooth_number' => 16,
            'cdt_code' => 'D2740',
            'description' => 'Crown',
            'fee' => 500,
        ]],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $claim = DentalInsuranceClaim::forClinic($clinic)->firstOrFail();
    expect($claim->payer_plan_id)->toBe($payerPlan->id)
        ->and((float) $claim->covered_amount)->toBe(300.0) // 80% of 500 capped at 300
        ->and((float) $claim->patient_portion)->toBe(200.0);

    $this->actingAs($owner)->patch(route('dental.claims.pre-auth', $claim), [
        'pre_auth_status' => 'approved',
        'pre_auth_number' => 'PA-100',
    ])->assertRedirect();
    expect($claim->fresh()->pre_auth_status)->toBe('approved')
        ->and($claim->fresh()->pre_auth_approved_at)->not->toBeNull();

    // 4. Shareable intake link & public submission + anesthesia consent template
    $this->actingAs($owner)->post(route('dental.patients.intake-link', $patient))->assertRedirect();
    $history = DentalMedicalHistory::forClinic($clinic)->where('patient_id', $patient->id)->firstOrFail();
    expect($history->intake_token)->not->toBeEmpty();

    $this->get(route('dental.intake.show', ['token' => $history->intake_token]))
        ->assertOk()
        ->assertSee($patient->name);

    $this->post(route('dental.intake.store', ['token' => $history->intake_token]), [
        'conditions' => ['penicillin_allergy', 'anticoagulants'],
        'allergies_text' => 'Sulfa',
        'current_medications' => 'Warfarin 5mg',
    ])->assertRedirect();

    $history->refresh();
    expect($history->intake_submitted_at)->not->toBeNull()
        ->and($history->reviewed_at)->toBeNull()
        ->and($history->activeFlags())->toEqualCanonicalizing(['penicillin_allergy', 'anticoagulants']);

    $patientData = PatientData::where('assigned_patient_id', $patient->id)->latest('id')->firstOrFail();
    expect($patientData->allergies)->toContain('Penicillin')
        ->and($patientData->allergies)->toContain('Sulfa');

    expect(in_array('anesthesia', DentalConsentTemplates::KEYS, true))->toBeTrue();
    expect($this->actingAs($owner)->get(route('dental.consents.index', $patient))->assertOk()->getContent())->toContain('Anesthesia');
});

it('sends 2h and guest reminders, surfaces DoctorNote follow-ups, and supports DICOM uploads with visit links', function () {
    [$clinic, $owner, $doctor, $patient] = makeReviewClinic('Reminders Imaging Dental');

    $guestApt = Appointment::create([
        'doctor_id' => $doctor->id,
        'patient_id' => null,
        'guest_name' => 'Guest Soon',
        'guest_phone' => '+15559990001',
        'guest_email' => 'guest.soon@dental.local',
        'appointment_date' => now()->addHour(),
        'appointment_end' => now()->addHour()->addMinutes(30),
        'duration' => 30,
        'status' => 'confirmed',
        'appointment_type' => 'in_person',
        'reminder_sent' => false,
    ]);

    $smsMock = Mockery::mock(SmsService::class);
    $smsMock->shouldReceive('send')->once()->andReturn(['success' => true]);
    app()->instance(SmsService::class, $smsMock);

    $this->artisan('dental:send-reminders')->assertSuccessful();
    expect(DentalRecallLog::where('appointment_id', $guestApt->id)->where('reminder_type', 'appointment_2h')->where('status', 'sent')->exists())->toBeTrue()
        ->and($guestApt->fresh()->reminder_sent)->toBeTrue();

    // DoctorNote follow-up queue
    DoctorNote::create([
        'doctor_id' => $owner->id,
        'patient_id' => $patient->id,
        'title' => 'Post-op review due',
        'note_text' => 'Check healing after extraction.',
        'note_type' => 'text',
        'follow_up_required' => true,
        'follow_up_date' => now()->subDay(),
    ]);

    $followUps = app(DentalReminderService::class)->dueDoctorNoteFollowUps($clinic);
    expect($followUps)->toHaveCount(1);
    $this->actingAs($owner)->get(route('dental.recalls.index'))
        ->assertOk()
        ->assertSee('Post-op review due');

    // DICOM upload with linked visit + specialty sheet extra fields
    Storage::fake('local');
    $visit = Appointment::create([
        'doctor_id' => $doctor->id,
        'patient_id' => $patient->id,
        'appointment_date' => now()->subDays(2),
        'appointment_end' => now()->subDays(2)->addMinutes(30),
        'duration' => 30,
        'status' => 'completed',
        'appointment_type' => 'in_person',
    ]);

    $dcm = UploadedFile::fake()->createWithContent('cbct-scan.dcm', 'DICM-test-content');
    $this->actingAs($owner)->post(route('dental.patients.media.store', $patient), [
        'upload_mode' => 'dicom',
        'media_type' => 'cbct',
        'tooth_number' => 36,
        'appointment_id' => $visit->id,
        'title' => 'CBCT Mandible',
        'file' => $dcm,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $media = DentalPatientMedia::forClinic($clinic)->where('media_type', 'cbct')->firstOrFail();
    expect($media->appointment_id)->toBe($visit->id)
        ->and($media->tooth_number)->toBe(36);

    $this->actingAs($owner)->get(route('dental.patients.media.show', [$patient, $media]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($owner)->post(route('dental.specialty-sheets.store', $patient), [
        'sheet_type' => 'ortho',
        'title' => 'Ortho Progress 1',
        'data' => [
            'angle_class' => 'Class II',
            'cephalometric_analysis' => 'ANB 5 degrees',
            'progress_comparison' => 'Improved alignment by 2mm',
        ],
    ])->assertRedirect();

    $sheet = DentalSpecialtySheet::forClinic($clinic)->firstOrFail();
    expect($sheet->data['progress_comparison'])->toBe('Improved alignment by 2mm');
});

it('renders all updated dental pages with pagination and translated labels', function () {
    [$clinic, $owner, $doctor, $patient] = makeReviewClinic('Pages Review Dental');

    DentalChair::create([
        'hospital_id' => $clinic->id,
        'name' => 'Chair #1',
        'is_active' => true,
    ]);

    $this->actingAs($owner)->get(route('dental.availability.index'))
        ->assertOk()
        ->assertSee('Chair #1');

    $this->actingAs($owner)->get(route('dental.operations.index', ['tab' => 'inventory']))
        ->assertOk()
        ->assertSee(__('dental.operations.add_item'));

    $this->actingAs($owner)->get(route('dental.operations.index', ['tab' => 'sterilization']))
        ->assertOk()
        ->assertSee(__('dental.operations.log_cycle'));

    $this->actingAs($owner)->get(route('dental.claims.index'))
        ->assertOk()
        ->assertSee(__('dental.claims.payer_plans_title'))
        ->assertSee(__('dental.claims.new_claim'));

    $this->actingAs($owner)->get(route('dental.analytics.index', [
        'from' => today()->subDays(3)->toDateString(),
        'to' => today()->toDateString(),
    ]))->assertOk()->assertSee(__('dental.analytics.custom_range'));

    $this->actingAs($owner)->get(route('dental.recalls.index'))
        ->assertOk()
        ->assertSee(__('dental.recalls.follow_up_queue'));

    $this->actingAs($owner)->get(route('dental.staff.index'))
        ->assertOk()
        ->assertSee(__('dental.staff.add'));

    $this->actingAs($owner)->get(route('dental.patients.show', $patient))
        ->assertOk()
        ->assertSee(__('dental.patients.dicom_section'));
});
