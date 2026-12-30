<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\DoctorNote;
use App\Models\User;
use App\Services\Dental\DentalTranscriptionService;
use App\Support\DentalClinicContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DentalNoteController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $doctorUserIds = $context->clinicDoctorUserIds();
        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();

        $notes = DoctorNote::query()
            ->whereIn('doctor_id', $doctorUserIds)
            ->where(function ($query) use ($patientIds) {
                $query->whereNull('patient_id');
                if (! empty($patientIds)) {
                    $query->orWhereIn('patient_id', $patientIds);
                }
            })
            ->with(['patient', 'doctor'])
            ->latest()
            ->paginate(15);

        $patients = $context->clinicPatientsQuery()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('dental.notes.index', [
            'notes' => $notes,
            'patients' => $patients,
            'actingDoctor' => $context->resolveDoctorForUser($request->user()),
            'doctorsById' => $context->clinicDoctors()->keyBy('id'),
        ]);
    }

    public function store(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();
        $doctorUserId = $this->actingDoctorUserId($context, $request->user());
        abort_if(! $doctorUserId, 403, 'No clinic doctor profile available.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'note_text' => ['required', 'string', 'max:20000'],
            'patient_id' => ['nullable', 'integer', Rule::in($patientIds)],
            'category' => ['nullable', 'string', 'max:60'],
            'is_private' => ['nullable', 'boolean'],
            'follow_up_required' => ['nullable', 'boolean'],
            'follow_up_date' => ['nullable', 'required_if:follow_up_required,1', 'date'],
        ]);

        DoctorNote::create([
            'doctor_id' => $doctorUserId,
            'patient_id' => $validated['patient_id'] ?? null,
            'title' => $validated['title'],
            'note_text' => $validated['note_text'],
            'note_type' => 'text',
            'is_voice_note' => false,
            'is_private' => $request->boolean('is_private'),
            'category' => $validated['category'] ?? 'general',
            'follow_up_required' => $request->boolean('follow_up_required'),
            'follow_up_date' => $request->boolean('follow_up_required') ? ($validated['follow_up_date'] ?? null) : null,
        ]);

        return back()->with('dental_success', __('dental.notes.saved'));
    }

    public function update(Request $request, DoctorNote $note, DentalClinicContext $context): RedirectResponse
    {
        $this->ensureClinicNote($note, $context);

        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'note_text' => ['required', 'string', 'max:20000'],
            'patient_id' => ['nullable', 'integer', Rule::in($patientIds)],
            'category' => ['nullable', 'string', 'max:60'],
            'is_private' => ['nullable', 'boolean'],
            'follow_up_required' => ['nullable', 'boolean'],
            'follow_up_date' => ['nullable', 'required_if:follow_up_required,1', 'date'],
        ]);

        $note->update([
            'patient_id' => $validated['patient_id'] ?? null,
            'title' => $validated['title'],
            'note_text' => $validated['note_text'],
            'category' => $validated['category'] ?? 'general',
            'is_private' => $request->boolean('is_private'),
            'follow_up_required' => $request->boolean('follow_up_required'),
            'follow_up_date' => $request->boolean('follow_up_required') ? ($validated['follow_up_date'] ?? null) : null,
        ]);

        return back()->with('dental_success', __('dental.notes.saved'));
    }

    public function destroy(DoctorNote $note, DentalClinicContext $context): RedirectResponse
    {
        $this->ensureClinicNote($note, $context);

        $note->delete();

        return back()->with('dental_success', __('dental.notes.deleted'));
    }

    public function transcribe(Request $request, DentalClinicContext $context): JsonResponse
    {
        $validated = $request->validate([
            'audio' => ['required', 'file', 'max:25600', 'mimes:mp3,wav,m4a,webm,weba,ogg,mpga,mpeg'],
            'language' => ['nullable', 'in:auto,ar,en'],
        ]);

        $service = app(DentalTranscriptionService::class);

        if (! $service->available()) {
            return response()->json([
                'success' => false,
                'message' => __('dental.voice.unavailable'),
            ], 503);
        }

        $text = $service->transcribe($request->file('audio'), $validated['language'] ?? 'auto');

        if (trim($text) === '') {
            return response()->json([
                'success' => false,
                'message' => __('dental.voice.transcription_failed'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'transcript' => $text,
        ]);
    }

    private function actingDoctorUserId(DentalClinicContext $context, ?User $user): ?int
    {
        if ($user) {
            $doctor = $user->getEffectiveDoctor();
            if ($doctor && in_array((int) $doctor->id, $context->clinicDoctorIds(), true)) {
                return (int) $doctor->user_id;
            }
        }

        return $context->clinicDoctorUserIds()[0] ?? null;
    }

    private function ensureClinicNote(DoctorNote $note, DentalClinicContext $context): void
    {
        abort_unless(in_array((int) $note->doctor_id, $context->clinicDoctorUserIds(), true), 403);

        if ($note->patient_id !== null) {
            $patient = User::find($note->patient_id);
            abort_unless($patient && $context->canAccessPatient($patient), 403);
        }
    }
}
