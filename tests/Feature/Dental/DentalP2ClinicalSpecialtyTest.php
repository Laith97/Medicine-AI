<?php

use App\Enums\Dental\DentalStaffRole;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalPerioChart;
use App\Models\Dental\DentalSpecialtySheet;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalChartPayloadService;
use App\Support\DentalClinicContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeP2ClinicalClinic(string $name = 'Specialty Dental'): array
{
    $clinic = Hospital::factory()->dental()->create(['name' => $name]);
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

    return [$clinic, $owner, $patient];
}

it('records 6-point periodontal charts, computes metrics, streams PDF, and enforces isolation', function () {
    [$clinic, $owner, $patient] = makeP2ClinicalClinic('Perio Dental');
    [$otherClinic, $otherOwner] = makeP2ClinicalClinic('Other Perio Dental');

    $receptionist = User::create([
        'name' => 'Perio Desk',
        'email' => 'perio.desk@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => DentalStaffRole::Receptionist->value,
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'email_verified_at' => now(),
    ]);
    $receptionist->is_active = true;
    $receptionist->save();

    // Receptionist cannot access perio chart
    $this->actingAs($receptionist)->get(route('dental.perio.index', $patient))->assertForbidden();

    // Record 2 teeth (12 sites total): 3 sites >= 4mm, 1 site >= 6mm, 3 BOP sites, 1 plaque tooth
    $this->actingAs($owner)->post(route('dental.perio.store', $patient), [
        'recorded_at' => today()->toDateString(),
        'notes' => 'Localized chronic periodontitis',
        'measurements' => [
            '16' => [
                'pd_b' => [2, 4, 6],
                'pd_l' => [2, 3, 5],
                'rec_b' => [0, 1, 2],
                'bop' => [false, true, true, false, false, true],
                'mobility' => 1,
                'furcation' => 1,
                'plaque' => true,
            ],
            '11' => [
                'pd_b' => [2, 2, 2],
                'pd_l' => [2, 2, 2],
                'bop' => [],
                'mobility' => 0,
                'furcation' => 0,
                'plaque' => false,
            ],
        ],
    ])->assertRedirect();

    $exam = DentalPerioChart::forClinic($clinic)->firstOrFail();
    expect((float) $exam->bop_percentage)->toBe(25.0)
        ->and((float) $exam->plaque_percentage)->toBe(50.0)
        ->and($exam->max_depth_mm)->toBe(6)
        ->and($exam->sites_ge_4mm)->toBe(3)
        ->and($exam->sites_ge_6mm)->toBe(1);

    $this->actingAs($owner)->get(route('dental.perio.index', $patient))
        ->assertOk()
        ->assertSee('25.0%');

    $this->actingAs($owner)->get(route('dental.perio.pdf', $exam))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Cross-clinic isolation
    $this->actingAs($otherOwner)->get(route('dental.perio.pdf', $exam))->assertForbidden();
    $this->actingAs($otherOwner)->delete(route('dental.perio.destroy', $exam))->assertForbidden();
});

it('manages endo, implant, and ortho specialty sheets with PDF export and isolation', function () {
    [$clinic, $owner, $patient] = makeP2ClinicalClinic('Endo Dental');
    [$otherClinic, $otherOwner] = makeP2ClinicalClinic('Other Endo Dental');

    $this->actingAs($owner)->post(route('dental.specialty-sheets.store', $patient), [
        'sheet_type' => 'implant',
        'tooth_number' => 36,
        'title' => 'Lower Molar Implant #36',
        'performed_at' => today()->toDateString(),
        'data' => [
            'system_brand' => 'Straumann BLX',
            'diameter_mm' => '4.5',
            'length_mm' => '10',
            'bone_quality' => 'D2',
            'torque_ncm' => '35',
        ],
        'notes' => 'Primary stability achieved.',
    ])->assertRedirect();

    $sheet = DentalSpecialtySheet::forClinic($clinic)->firstOrFail();
    expect($sheet->sheet_type)->toBe('implant')
        ->and($sheet->tooth_number)->toBe(36)
        ->and($sheet->data['system_brand'])->toBe('Straumann BLX');

    $this->actingAs($owner)->put(route('dental.specialty-sheets.update', $sheet), [
        'status' => 'completed',
    ])->assertRedirect();
    expect($sheet->fresh()->status)->toBe('completed');

    $this->actingAs($owner)->get(route('dental.specialty-sheets.pdf', $sheet))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($otherOwner)->get(route('dental.specialty-sheets.pdf', $sheet))->assertForbidden();
    $this->actingAs($otherOwner)->delete(route('dental.specialty-sheets.destroy', $sheet))->assertForbidden();

    $this->actingAs($owner)->delete(route('dental.specialty-sheets.destroy', $sheet))->assertRedirect();
    expect(DentalSpecialtySheet::find($sheet->id))->toBeNull();
});

it('uploads tooth-linked X-rays, saves vector annotations and calibration, and exposes them in chart payload', function () {
    Storage::fake('local');
    [$clinic, $owner, $patient] = makeP2ClinicalClinic('Imaging Dental');
    [$otherClinic, $otherOwner] = makeP2ClinicalClinic('Other Imaging Dental');

    $this->actingAs($owner)->post(route('dental.patients.media.store', $patient), [
        'upload_mode' => 'single',
        'media_type' => 'xray',
        'tooth_number' => 16,
        'title' => 'Periapical #16',
        'file' => UploadedFile::fake()->image('xray16.png', 600, 400),
    ])->assertRedirect();

    $media = DentalPatientMedia::forClinic($clinic)->firstOrFail();
    expect($media->tooth_number)->toBe(16);

    $this->actingAs($owner)->get(route('dental.patients.media.annotate', [$patient, $media]))
        ->assertOk()
        ->assertSee('Periapical #16');

    $this->actingAs($owner)->putJson(route('dental.patients.media.annotations.save', [$patient, $media]), [
        'tooth_number' => 16,
        'calibration_mm_per_px' => 0.0525,
        'annotations' => [
            ['type' => 'ruler', 'x1' => 10, 'y1' => 20, 'x2' => 210, 'y2' => 20, 'color' => '#DE6262'],
            ['type' => 'text', 'x1' => 50, 'y1' => 60, 'label' => 'Apical lesion', 'color' => '#DE6262'],
        ],
    ])->assertOk()->assertJsonPath('success', true);

    $media->refresh();
    expect($media->annotations)->toHaveCount(2)
        ->and((float) $media->calibration_mm_per_px)->toBe(0.0525);

    $payload = app(DentalChartPayloadService::class)->buildChartPayload(
        $clinic,
        $patient,
        new DentalClinicContext($clinic),
        $owner
    );
    expect($payload['tooth_media'])->toHaveCount(1)
        ->and($payload['tooth_media'][0]['tooth_number'])->toBe(16)
        ->and($payload['tooth_media'][0]['annotations_count'])->toBe(2);

    // Cross-clinic isolation
    $this->actingAs($otherOwner)->putJson(route('dental.patients.media.annotations.save', [$patient, $media]), [
        'annotations' => [],
    ])->assertForbidden();
});
