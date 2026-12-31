<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\PatientData;
use App\Models\User;
use App\Services\Dental\DentalPatientImportService;
use App\Support\DentalClinicContext;
use App\Support\DentalPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DentalPatientController extends Controller
{
    public function __construct(protected DentalPatientImportService $importService) {}

    public function index(Request $request, DentalClinicContext $context)
    {
        $search = trim((string) $request->get('q', ''));

        $patients = $context->clinicPatientsQuery()
            ->with(['patientData'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $importPreview = session('dental_import_preview');

        return view('dental.patients.index', compact('patients', 'search', 'importPreview'));
    }

    public function store(Request $request, DentalClinicContext $context)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $clinic = $context->clinic;
        $phoneDigits = preg_replace('/\D+/', '', (string) ($validated['phone'] ?? '')) ?? '';
        $email = $validated['email'] ?? null;
        if (! $email) {
            $emailKey = $phoneDigits !== '' ? $phoneDigits : Str::lower(Str::random(8));
            $email = "patient.{$clinic->id}.{$emailKey}.".Str::lower(Str::random(4)).'@dental.local';
        }

        $doctorUser = Auth::user()->getEffectiveDoctorUser();

        $patient = User::create([
            'name' => $validated['name'],
            'email' => $email,
            'phone' => $validated['phone'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'role' => 'patient',
            'hospital_id' => $clinic->id,
            'primary_doctor_id' => $doctorUser?->id,
            'password' => Hash::make(Str::random(24)),
        ]);

        $allergies = DentalClinicContext::parseAllergies($validated['allergies'] ?? null);

        if (! empty($allergies) || ! empty($validated['notes'])) {
            PatientData::create([
                'name' => $patient->name,
                'age' => $patient->age ?? 0,
                'gender' => $patient->gender ?? 'other',
                'user_id' => Auth::id(),
                'assigned_patient_id' => $patient->id,
                'allergies' => $allergies,
                'additional_notes' => $validated['notes'] ?? null,
            ]);
        }

        return redirect()
            ->route('dental.patients.show', $patient)
            ->with('dental_success', __('dental.settings.saved'));
    }

    public function show(User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $clinic = $context->clinic;
        $patientData = PatientData::where('assigned_patient_id', $patient->id)->latest('id')->first();

        $treatments = DentalToothRecord::with('procedure')
            ->forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->orderByDesc('created_at')
            ->get();

        $installments = DentalInstallment::forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->orderBy('due_date')
            ->get();

        $media = DentalPatientMedia::forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->orderByDesc('created_at')
            ->get();

        $xrays = $media->whereIn('media_type', ['xray', 'intraoral'])->values();
        $scans3d = $media->where('media_type', 'scan_3d')->values();
        $beforeAfterPairs = $media->whereIn('media_type', ['before', 'after'])
            ->whereNotNull('pair_group_id')
            ->groupBy('pair_group_id')
            ->map(function ($group) {
                $before = $group->firstWhere('media_type', 'before');
                $after = $group->firstWhere('media_type', 'after');
                if (! $before || ! $after) {
                    return null;
                }

                return [
                    'id' => $before->pair_group_id,
                    'title' => $before->title ?: $after->title,
                    'before' => $before,
                    'after' => $after,
                ];
            })
            ->filter()
            ->values();

        $plans = DentalTreatmentPlan::forClinic($clinic)
            ->where('patient_id', $patient->id)
            ->get();

        $totalPlanned = $plans->isNotEmpty()
            ? round((float) $plans->sum('net_amount'), 2)
            : round((float) $treatments->sum('price'), 2);
        $totalPaid = round((float) $installments->sum('paid_amount'), 2);
        $installmentOutstanding = DentalInstallment::outstandingTotal($clinic, (int) $patient->id);

        return view('dental.patients.show', compact(
            'patient',
            'patientData',
            'treatments',
            'installments',
            'xrays',
            'scans3d',
            'beforeAfterPairs',
            'totalPlanned',
            'totalPaid',
            'installmentOutstanding'
        ));
    }

    public function update(Request $request, User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $canClinical = DentalPermissions::can($request->user(), 'clinical');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
        ];

        if ($canClinical) {
            $rules += [
                'allergies' => ['nullable', 'string', 'max:500'],
                'past_medical_history' => ['nullable', 'string', 'max:2000'],
                'medication_history' => ['nullable', 'string', 'max:2000'],
                'additional_notes' => ['nullable', 'string', 'max:2000'],
            ];
        }

        $validated = $request->validate($rules);

        $patient->forceFill([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
        ])->save();

        if ($canClinical) {
            $allergies = DentalClinicContext::parseAllergies($validated['allergies'] ?? null);

            $patientData = PatientData::where('assigned_patient_id', $patient->id)->latest('id')->first();
            if (! $patientData) {
                $patientData = new PatientData([
                    'user_id' => Auth::id(),
                    'assigned_patient_id' => $patient->id,
                ]);
            }

            $patientData->fill([
                'name' => $patient->name,
                'age' => $patient->age ?? 0,
                'gender' => $patient->gender ?? 'other',
                'allergies' => $allergies,
                'past_medical_history' => $validated['past_medical_history'] ?? null,
                'medication_history' => $validated['medication_history'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
            ])->save();
        }

        return back()->with('dental_success', __('dental.settings.saved'));
    }

    public function storeMedia(Request $request, User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $mode = $request->input('upload_mode', 'single');

        if ($mode === 'scan_3d') {
            $validated = $request->validate([
                'file' => ['required', 'file', 'max:51200'],
                'title' => ['nullable', 'string', 'max:160'],
                'notes' => ['nullable', 'string', 'max:500'],
            ]);

            $uploaded = $request->file('file');
            $ext = strtolower($uploaded->getClientOriginalExtension());
            if (! in_array($ext, ['stl', 'ply', 'obj'], true)) {
                return back()
                    ->withErrors(['file' => __('dental.patients.scan_3d_invalid_format')])
                    ->with('dental_error', __('dental.patients.scan_3d_invalid_format'));
            }

            $dir = "dental/{$context->clinicId()}/patients/{$patient->id}/scans";
            $filename = Str::uuid().".{$ext}";
            $path = $uploaded->storeAs($dir, $filename, 'local');

            DentalPatientMedia::create([
                'hospital_id' => $context->clinicId(),
                'patient_id' => $patient->id,
                'uploaded_by' => Auth::id(),
                'media_type' => 'scan_3d',
                'title' => $validated['title'] ?: pathinfo($uploaded->getClientOriginalName(), PATHINFO_FILENAME),
                'file_path' => $path,
                'taken_at' => now()->toDateString(),
                'notes' => $validated['notes'] ?? null,
            ]);
        } elseif ($mode === 'pair') {
            $validated = $request->validate([
                'before_file' => ['required', 'image', 'max:10240'],
                'after_file' => ['required', 'image', 'max:10240'],
                'title' => ['nullable', 'string', 'max:160'],
            ]);

            $pairId = (string) Str::uuid();
            $dir = "dental/{$context->clinicId()}/patients/{$patient->id}";

            foreach (['before' => 'before_file', 'after' => 'after_file'] as $type => $field) {
                $path = $request->file($field)->store($dir, 'local');
                DentalPatientMedia::create([
                    'hospital_id' => $context->clinicId(),
                    'patient_id' => $patient->id,
                    'uploaded_by' => Auth::id(),
                    'media_type' => $type,
                    'pair_group_id' => $pairId,
                    'title' => $validated['title'] ?? null,
                    'file_path' => $path,
                    'taken_at' => now()->toDateString(),
                ]);
            }
        } else {
            $validated = $request->validate([
                'file' => ['required', 'image', 'max:10240'],
                'media_type' => ['required', 'in:xray,intraoral'],
                'title' => ['nullable', 'string', 'max:160'],
                'notes' => ['nullable', 'string', 'max:500'],
            ]);

            $dir = "dental/{$context->clinicId()}/patients/{$patient->id}";
            $path = $request->file('file')->store($dir, 'local');

            DentalPatientMedia::create([
                'hospital_id' => $context->clinicId(),
                'patient_id' => $patient->id,
                'uploaded_by' => Auth::id(),
                'media_type' => $validated['media_type'],
                'title' => $validated['title'] ?? null,
                'file_path' => $path,
                'taken_at' => now()->toDateString(),
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        return back()->with('dental_success', __('dental.settings.saved'));
    }

    public function showMedia(User $patient, DentalPatientMedia $media, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);
        $this->authorize('view', $media);
        abort_unless((int) $media->patient_id === (int) $patient->id, 404);

        if (Storage::disk('local')->exists($media->file_path)) {
            $disk = 'local';
        } elseif (Storage::disk('public')->exists($media->file_path)) {
            $disk = 'public';
        } else {
            abort(404);
        }

        $headers = [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($media->media_type === 'scan_3d') {
            $headers['Content-Type'] = 'application/octet-stream';

            return Storage::disk($disk)->response($media->file_path, basename($media->file_path), $headers);
        }

        return Storage::disk($disk)->response($media->file_path, null, $headers);
    }

    public function destroyMedia(User $patient, DentalPatientMedia $media, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);
        $this->authorize('delete', $media);
        abort_unless((int) $media->patient_id === (int) $patient->id, 404);

        if (Storage::disk('local')->exists($media->file_path)) {
            Storage::disk('local')->delete($media->file_path);
        }
        if (Storage::disk('public')->exists($media->file_path)) {
            Storage::disk('public')->delete($media->file_path);
        }
        $media->delete();

        return back()->with('dental_success', __('dental.settings.deleted'));
    }

    public function previewImport(Request $request, DentalClinicContext $context)
    {
        $request->validate([
            'import_file' => ['required', 'file', 'max:10240'],
        ]);

        try {
            $preview = $this->importService->preview($context->clinic, $request->file('import_file'));

            return redirect()
                ->route('dental.patients.index')
                ->with('dental_import_preview', $preview);
        } catch (\Throwable $e) {
            return redirect()
                ->route('dental.patients.index')
                ->with('dental_error', $e->getMessage());
        }
    }

    public function commitImport(Request $request, DentalClinicContext $context)
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'mapping' => ['required', 'array'],
        ]);

        try {
            $result = $this->importService->commit(
                $context->clinic,
                $validated['token'],
                $validated['mapping'],
                Auth::user()->getEffectiveDoctorUser()?->id
            );

            return redirect()
                ->route('dental.patients.index')
                ->with('dental_success', __('dental.patients.import_success', [
                    'imported' => $result['imported'],
                    'skipped' => $result['skipped'],
                ]));
        } catch (\Throwable $e) {
            return redirect()
                ->route('dental.patients.index')
                ->with('dental_error', $e->getMessage());
        }
    }
}
