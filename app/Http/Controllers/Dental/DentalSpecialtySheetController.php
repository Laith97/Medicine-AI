<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalSpecialtySheet;
use App\Models\Dental\DentalToothRecord;
use App\Models\User;
use App\Support\DentalClinicContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DentalSpecialtySheetController extends Controller
{
    public function index(Request $request, User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $typeFilter = (string) $request->query('type', 'all');
        if (! in_array($typeFilter, array_merge(['all'], DentalSpecialtySheet::TYPES), true)) {
            $typeFilter = 'all';
        }

        $sheets = DentalSpecialtySheet::with('doctor.user')
            ->forClinic($context->clinic)
            ->where('patient_id', $patient->id)
            ->when($typeFilter !== 'all', fn ($q) => $q->where('sheet_type', $typeFilter))
            ->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->get();

        return view('dental.specialty-sheets.index', compact('patient', 'sheets', 'typeFilter'));
    }

    public function store(Request $request, User $patient, DentalClinicContext $context): RedirectResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'sheet_type' => ['required', Rule::in(DentalSpecialtySheet::TYPES)],
            'tooth_number' => ['nullable', 'integer', DentalToothRecord::fdiRule()],
            'title' => ['required', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(DentalSpecialtySheet::STATUSES)],
            'performed_at' => ['nullable', 'date'],
            'data' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DentalSpecialtySheet::create([
            'hospital_id' => $context->clinicId(),
            'patient_id' => $patient->id,
            'doctor_id' => $context->resolveDoctorForUser($request->user())?->id,
            'sheet_type' => $validated['sheet_type'],
            'tooth_number' => isset($validated['tooth_number']) ? (int) $validated['tooth_number'] : null,
            'title' => trim($validated['title']),
            'status' => $validated['status'] ?? 'active',
            'performed_at' => $validated['performed_at'] ?? today()->toDateString(),
            'data' => $validated['data'] ?? [],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('dental.specialty-sheets.index', ['patient' => $patient->id, 'type' => $validated['sheet_type']])
            ->with('dental_success', __('dental.specialty_sheets.saved'));
    }

    public function update(Request $request, DentalSpecialtySheet $sheet, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('update', $sheet);

        $validated = $request->validate([
            'tooth_number' => ['nullable', 'integer', DentalToothRecord::fdiRule()],
            'title' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(DentalSpecialtySheet::STATUSES)],
            'performed_at' => ['nullable', 'date'],
            'data' => ['sometimes', 'array'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $sheet->fill($validated)->save();

        return back()->with('dental_success', __('dental.specialty_sheets.saved'));
    }

    public function destroy(DentalSpecialtySheet $sheet, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('delete', $sheet);
        $sheet->delete();

        return back()->with('dental_success', __('dental.settings.deleted'));
    }

    public function pdf(DentalSpecialtySheet $sheet, DentalClinicContext $context)
    {
        $this->authorize('view', $sheet);
        $sheet->load(['patient', 'doctor.user']);

        $pdf = Pdf::loadView('dental.pdf.specialty-sheet', [
            'clinic' => $context->clinic,
            'sheet' => $sheet,
            'locale' => app()->getLocale(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('specialty-sheet-'.$sheet->id.'.pdf');
    }
}
