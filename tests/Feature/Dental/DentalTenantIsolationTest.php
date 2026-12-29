<?php

use App\Models\Appointment;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Specialty;
use App\Models\User;
use App\Support\DentalClinicContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

function makeDentalClinicWithDoctor(string $label = 'Clinic A'): array
{
    $clinic = Hospital::factory()->dental()->create(['name' => $label.' Dental']);
    $doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $clinic->id,
    ]);
    $doctor = Doctor::factory()->create([
        'user_id' => $doctorUser->id,
        'is_active' => true,
        'is_verified' => true,
    ]);
    $patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $clinic->id,
        'primary_doctor_id' => $doctorUser->id,
    ]);

    return compact('clinic', 'doctorUser', 'doctor', 'patient');
}

it('blocks non-dental hospital users from dental mode routes', function () {
    $generalHospital = Hospital::factory()->create(['clinic_type' => 'general']);
    $doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $generalHospital->id,
    ]);
    Doctor::factory()->create(['user_id' => $doctorUser->id, 'is_active' => true]);

    $this->actingAs($doctorUser)
        ->get(route('dental.today'))
        ->assertForbidden();
});

it('redirects dental clinic users from /dashboard and /hospital-admin/dashboard to /dental/today', function () {
    $a = makeDentalClinicWithDoctor('Redirect');
    $admin = User::factory()->create([
        'role' => 'hospital_admin',
        'hospital_id' => $a['clinic']->id,
    ]);

    $this->actingAs($a['doctorUser'])
        ->get('/dashboard')
        ->assertRedirect(route('dental.today'));

    $this->actingAs($admin)
        ->get('/hospital-admin/dashboard')
        ->assertRedirect(route('dental.today'));
});

it('enforces strict tenant isolation across two dental clinics', function () {
    $a = makeDentalClinicWithDoctor('Alpha');
    $b = makeDentalClinicWithDoctor('Beta');

    $procB = DentalProcedure::forClinic($b['clinic'])->firstOrFail();

    $recordB = $this->actingAs($b['doctorUser'])
        ->postJson(route('dental.api.tooth-records.store', $b['patient']), [
            'tooth_number' => 21,
            'procedure_id' => $procB->id,
            'status' => 'planned',
            'price' => 300,
        ])->assertCreated()->json('record.id');

    $instB = DentalInstallment::create([
        'hospital_id' => $b['clinic']->id,
        'patient_id' => $b['patient']->id,
        'total_amount' => 300,
        'paid_amount' => 100,
        'status' => 'partial',
        'payment_method' => 'cash',
        'receipt_number' => 'RCP-ISO-'.uniqid(),
    ]);

    // Clinic A can view its own patient chart
    $this->actingAs($a['doctorUser'])
        ->get(route('dental.chart.show', $a['patient']))
        ->assertOk();

    // Clinic A cannot view or mutate Clinic B's patient, tooth record, voice AI, or receipt
    $this->actingAs($a['doctorUser'])
        ->get(route('dental.patients.show', $b['patient']))
        ->assertForbidden();

    $this->actingAs($a['doctorUser'])
        ->getJson(route('dental.api.chart.state', $b['patient']))
        ->assertForbidden();

    $this->actingAs($a['doctorUser'])
        ->putJson(route('dental.api.tooth-records.update', DentalToothRecord::findOrFail($recordB)), [
            'status' => 'completed',
        ])->assertForbidden();

    $this->actingAs($a['doctorUser'])
        ->deleteJson(route('dental.api.tooth-records.destroy', DentalToothRecord::findOrFail($recordB)))
        ->assertForbidden();

    $this->actingAs($a['doctorUser'])
        ->postJson(route('dental.api.voice-chart.apply', $b['patient']), [
            'teeth_actions' => [['tooth_number' => 11, 'price' => 50]],
        ])->assertForbidden();

    $this->actingAs($a['doctorUser'])
        ->get(route('dental.installments.receipt', $instB))
        ->assertForbidden();
});

it('renders all 5 core dental sections plus settings and switches cleanly to Arabic RTL', function () {
    $a = makeDentalClinicWithDoctor('Bilingual');

    foreach ([
        route('dental.today'),
        route('dental.patients.index'),
        route('dental.appointments.index'),
        route('dental.chart.index'),
        route('dental.finance.index'),
        route('dental.procedures.index'),
    ] as $url) {
        $this->actingAs($a['doctorUser'])
            ->get($url)
            ->assertOk()
            ->assertSee('dir="ltr"', false);
    }

    $this->actingAs($a['doctorUser'])
        ->post(route('dental.locale'), ['locale' => 'ar']);

    $this->actingAs($a['doctorUser'])
        ->get(route('dental.today'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('ملخص اليوم');
});

it('stores dental patient media on private local disk and enforces tenant isolation on streaming', function () {
    Storage::fake('local');
    Storage::fake('public');

    $a = makeDentalClinicWithDoctor('MediaA');
    $b = makeDentalClinicWithDoctor('MediaB');

    $this->actingAs($a['doctorUser'])
        ->post(route('dental.patients.media.store', $a['patient']), [
            'upload_mode' => 'single',
            'media_type' => 'xray',
            'title' => 'Panoramic X-Ray',
            'file' => UploadedFile::fake()->image('xray.png'),
        ])->assertRedirect();

    $media = DentalPatientMedia::forClinic($a['clinic'])->firstOrFail();
    Storage::disk('local')->assertExists($media->file_path);
    Storage::disk('public')->assertMissing($media->file_path);

    // Same clinic can stream private media
    $this->actingAs($a['doctorUser'])
        ->get(route('dental.patients.media.show', [$a['patient'], $media]))
        ->assertOk();

    // Cross clinic denied
    $this->actingAs($b['doctorUser'])
        ->get(route('dental.patients.media.show', [$a['patient'], $media]))
        ->assertForbidden();

    // Unauthenticated denied (redirect to login)
    Auth::logout();
    $this->get(route('dental.patients.media.show', [$a['patient'], $media]))
        ->assertRedirect(route('login'));
});

it('does not leak another hospitals patient in clinicPatientsQuery even with cross-clinic appointment', function () {
    $a = makeDentalClinicWithDoctor('LeakA');
    $b = makeDentalClinicWithDoctor('LeakB');

    // Simulate a patient explicitly tied to Clinic B having an appointment or primary_doctor_id pointing to Clinic A
    $b['patient']->update(['primary_doctor_id' => $a['doctorUser']->id]);
    Appointment::create([
        'doctor_id' => $a['doctor']->id,
        'patient_id' => $b['patient']->id,
        'appointment_date' => now()->addDay(),
        'appointment_end' => now()->addDay()->addMinutes(30),
        'duration' => 30,
        'status' => 'pending',
    ]);

    $ctxA = new DentalClinicContext($a['clinic']);
    $ids = $ctxA->clinicPatientsQuery()->pluck('id')->all();

    expect($ids)->toContain($a['patient']->id);
    expect($ids)->not->toContain($b['patient']->id);
});

it('does not mutate database on GET for standalone dental doctor and provisions only on POST activate', function () {
    $specialty = Specialty::firstOrCreate(
        ['slug' => 'dental'],
        ['name' => 'Dentistry', 'is_active' => true]
    );

    $soloUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => null,
    ]);
    Doctor::factory()->create([
        'user_id' => $soloUser->id,
        'specialty_id' => $specialty->id,
        'is_active' => true,
    ]);

    $initialHospitalCount = Hospital::count();

    // GET redirects to explicit activation page without creating a Hospital
    $this->actingAs($soloUser)
        ->get(route('dental.today'))
        ->assertRedirect(route('dental.activate.show'));

    expect(Hospital::count())->toBe($initialHospitalCount);
    expect($soloUser->fresh()->hospital_id)->toBeNull();

    // GET activation page also does not mutate DB
    $this->actingAs($soloUser)
        ->get(route('dental.activate.show'))
        ->assertOk();
    expect(Hospital::count())->toBe($initialHospitalCount);

    // POST activates and provisions solo dental clinic
    $this->actingAs($soloUser)
        ->post(route('dental.activate.store'))
        ->assertRedirect(route('dental.today'));

    expect(Hospital::count())->toBe($initialHospitalCount + 1);
    expect($soloUser->fresh()->hospital_id)->not->toBeNull();
});
