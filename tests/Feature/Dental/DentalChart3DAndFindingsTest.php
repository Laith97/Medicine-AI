<?php

use App\Models\Dental\DentalChart;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothFinding;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function setupDental3DClinic(): array
{
    $clinic = Hospital::factory()->dental()->create();
    $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $clinic->id]);
    $doctor = Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);
    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $doctorUser->id,
        'date_of_birth' => now()->subYears(28)->toDateString(),
    ]);
    $procedures = DentalProcedure::forClinic($clinic)->get();

    return compact('clinic', 'doctorUser', 'doctor', 'patient', 'procedures');
}

it('auto-selects deciduous dentition for patients under 12 and adult dentition otherwise without overwriting manual toggles', function () {
    $ctx = setupDental3DClinic();

    $child = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $ctx['clinic']->id,
        'primary_doctor_id' => $ctx['doctorUser']->id,
        'date_of_birth' => now()->subYears(7)->toDateString(),
    ]);

    // Child defaults to deciduous
    $childRes = $this->actingAs($ctx['doctorUser'])
        ->getJson(route('dental.api.chart.state', $child))
        ->assertOk();
    expect($childRes->json('chart.dentition_type'))->toBe('deciduous');
    expect($childRes->json('patient.age'))->toBe(7);

    // Adult defaults to adult
    $adultRes = $this->actingAs($ctx['doctorUser'])
        ->getJson(route('dental.api.chart.state', $ctx['patient']))
        ->assertOk();
    expect($adultRes->json('chart.dentition_type'))->toBe('adult');
    expect($adultRes->json('patient.age'))->toBe(28);

    // Manual override on child persists on subsequent fetch
    $this->actingAs($ctx['doctorUser'])
        ->patchJson(route('dental.api.chart.settings', $child), [
            'dentition_type' => 'adult',
        ])->assertOk();

    $refetch = $this->actingAs($ctx['doctorUser'])
        ->getJson(route('dental.api.chart.state', $child))
        ->assertOk();
    expect($refetch->json('chart.dentition_type'))->toBe('adult');
    expect(DentalChart::where('patient_id', $child->id)->firstOrFail()->dentition_type)->toBe('adult');
});

it('creates, validates, lists, and deletes baseline exam findings without affecting billing totals or installments', function () {
    $ctx = setupDental3DClinic();

    // Store decay with surface O
    $decayRes = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctx['patient']), [
            'tooth_number' => 16,
            'finding_type' => 'decay',
            'surface' => 'o',
            'notes' => 'Occlusal caries',
        ])->assertCreated();

    expect($decayRes->json('success'))->toBeTrue();
    expect($decayRes->json('finding.surface'))->toBe('O');
    expect((float) $decayRes->json('state.plan.total_amount'))->toBe(0.0);
    expect((float) $decayRes->json('state.plan.net_amount'))->toBe(0.0);
    $decayId = $decayRes->json('finding.id');

    // Store missing & old_work
    $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctx['patient']), [
            'tooth_number' => 36,
            'finding_type' => 'missing',
        ])->assertCreated();

    $oldWorkRes = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctx['patient']), [
            'tooth_number' => 21,
            'finding_type' => 'old_work',
            'notes' => 'Existing crown',
        ])->assertCreated();

    expect($oldWorkRes->json('state.findings'))->toHaveCount(3);
    expect((float) $oldWorkRes->json('state.plan.total_amount'))->toBe(0.0);
    expect(DentalInstallment::forClinic($ctx['clinic'])->where('patient_id', $ctx['patient']->id)->count())->toBe(0);

    // Reject invalid FDI tooth number and invalid finding_type
    $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctx['patient']), [
            'tooth_number' => 19,
            'finding_type' => 'decay',
        ])->assertUnprocessable();

    $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctx['patient']), [
            'tooth_number' => 16,
            'finding_type' => 'invalid_type',
        ])->assertUnprocessable();

    // Delete decay finding
    $finding = DentalToothFinding::findOrFail($decayId);
    $delRes = $this->actingAs($ctx['doctorUser'])
        ->deleteJson(route('dental.api.tooth-findings.destroy', $finding))
        ->assertOk();

    expect($delRes->json('state.findings'))->toHaveCount(2);
    expect(DentalToothFinding::find($decayId))->toBeNull();
});

it('enforces tenant isolation for exam findings and printable treatment plans', function () {
    $ctxA = setupDental3DClinic();
    $ctxB = setupDental3DClinic();

    $findingA = $this->actingAs($ctxA['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctxA['patient']), [
            'tooth_number' => 11,
            'finding_type' => 'decay',
        ])->assertCreated()->json('finding.id');

    $this->actingAs($ctxB['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctxA['patient']), [
            'tooth_number' => 12,
            'finding_type' => 'missing',
        ])->assertForbidden();

    $this->actingAs($ctxB['doctorUser'])
        ->deleteJson(route('dental.api.tooth-findings.destroy', DentalToothFinding::findOrFail($findingA)))
        ->assertForbidden();

    $this->actingAs($ctxB['doctorUser'])
        ->get(route('dental.chart.print-plan', $ctxA['patient']))
        ->assertForbidden();
});

it('includes 3D metadata, findings, and endpoints in chart payload and renders printable treatment plan', function () {
    $ctx = setupDental3DClinic();
    $crown = $ctx['procedures']->firstWhere('name_en', 'Zirconia Crown') ?? $ctx['procedures']->first();

    $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-records.store', $ctx['patient']), [
            'tooth_number' => 21,
            'procedure_id' => $crown->id,
            'price' => 350,
            'shade' => 'A2',
            'status' => 'planned',
        ])->assertCreated();

    $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctx['patient']), [
            'tooth_number' => 16,
            'finding_type' => 'decay',
            'surface' => 'O',
        ])->assertCreated();

    $state = $this->actingAs($ctx['doctorUser'])
        ->getJson(route('dental.api.chart.state', $ctx['patient']))
        ->assertOk()
        ->json();

    expect($state['finding_types'])->toBe(['decay', 'missing', 'old_work']);
    expect($state['findings'])->toHaveCount(1);
    expect($state['records'][0])->toHaveKey('procedure_category');
    expect($state['endpoints'])->toHaveKeys(['storeFinding', 'deleteFindingBase', 'printTreatmentPlan']);

    $this->actingAs($ctx['doctorUser'])
        ->get(route('dental.chart.print-plan', $ctx['patient']))
        ->assertOk()
        ->assertSee($ctx['patient']->name)
        ->assertSee('350.00')
        ->assertSee('A2')
        ->assertSee('#16');
});

it('supports multi-surface MOD findings and procedures', function () {
    $ctx = setupDental3DClinic();
    $filling = $ctx['procedures']->firstWhere('category', 'restorative') ?? $ctx['procedures']->first();

    $findingRes = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-findings.store', $ctx['patient']), [
            'tooth_number' => 16,
            'finding_type' => 'decay',
            'surface' => 'mod',
            'notes' => 'Three-surface caries',
        ])->assertCreated();

    expect($findingRes->json('finding.surface'))->toBe('MOD');

    $recRes = $this->actingAs($ctx['doctorUser'])
        ->postJson(route('dental.api.tooth-records.store', $ctx['patient']), [
            'tooth_number' => 26,
            'procedure_id' => $filling->id,
            'surface' => 'modbl',
            'status' => 'planned',
            'price' => 180,
        ])->assertCreated();

    expect($recRes->json('record.surface'))->toBe('MODBL');
});

it('uploads, lists in chart state, downloads securely, validates extension, enforces tenant isolation, and deletes 3D intraoral scans', function () {
    Storage::fake('local');

    $ctxA = setupDental3DClinic();
    $ctxB = setupDental3DClinic();

    $stlContent = "solid tri\nfacet normal 0 0 1\nouter loop\nvertex 0 0 0\nvertex 1 0 0\nvertex 0 1 0\nendloop\nendfacet\nendsolid tri\n";
    $stlFile = UploadedFile::fake()->createWithContent('upper-arch.stl', $stlContent);

    $this->actingAs($ctxA['doctorUser'])
        ->post(route('dental.patients.media.store', $ctxA['patient']), [
            'upload_mode' => 'scan_3d',
            'title' => 'Upper Arch STL',
            'file' => $stlFile,
        ])->assertRedirect();

    $scan = DentalPatientMedia::forClinic($ctxA['clinic'])
        ->where('patient_id', $ctxA['patient']->id)
        ->where('media_type', 'scan_3d')
        ->firstOrFail();

    expect(strtolower(pathinfo($scan->file_path, PATHINFO_EXTENSION)))->toBe('stl');
    Storage::disk('local')->assertExists($scan->file_path);

    // Included in chart state payload
    $state = $this->actingAs($ctxA['doctorUser'])
        ->getJson(route('dental.api.chart.state', $ctxA['patient']))
        ->assertOk()
        ->json();
    expect($state['scans_3d'])->toHaveCount(1);
    expect($state['scans_3d'][0]['format'])->toBe('stl');
    expect($state['scans_3d'][0]['title'])->toBe('Upper Arch STL');

    // Authorized clinic can download with nosniff
    $dl = $this->actingAs($ctxA['doctorUser'])
        ->get(route('dental.patients.media.show', [$ctxA['patient'], $scan]))
        ->assertOk();
    expect($dl->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    // Cross-clinic download forbidden
    $this->actingAs($ctxB['doctorUser'])
        ->get(route('dental.patients.media.show', [$ctxA['patient'], $scan]))
        ->assertForbidden();

    // Disallowed extension rejected
    $badFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
    $this->actingAs($ctxA['doctorUser'])
        ->post(route('dental.patients.media.store', $ctxA['patient']), [
            'upload_mode' => 'scan_3d',
            'title' => 'Bad',
            'file' => $badFile,
        ])->assertSessionHasErrors('file');

    expect(DentalPatientMedia::forClinic($ctxA['clinic'])->where('media_type', 'scan_3d')->count())->toBe(1);

    // Delete removes DB record and file
    $this->actingAs($ctxA['doctorUser'])
        ->delete(route('dental.patients.media.destroy', [$ctxA['patient'], $scan]))
        ->assertRedirect();

    expect(DentalPatientMedia::find($scan->id))->toBeNull();
    Storage::disk('local')->assertMissing($scan->file_path);
});
