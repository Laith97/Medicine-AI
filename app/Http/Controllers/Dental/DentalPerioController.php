<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalPerioChart;
use App\Models\User;
use App\Support\DentalClinicContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DentalPerioController extends Controller
{
    public function index(Request $request, User $patient, DentalClinicContext $context)
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $exams = DentalPerioChart::with('doctor.user')
            ->forClinic($context->clinic)
            ->where('patient_id', $patient->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get();

        $activeExam = $request->filled('exam_id')
            ? $exams->firstWhere('id', (int) $request->query('exam_id'))
            : $exams->first();

        $compareExam = null;
        if ($request->filled('compare_id')) {
            $compareExam = $exams->firstWhere('id', (int) $request->query('compare_id'));
        } elseif ($activeExam) {
            $compareExam = $exams->first(fn (DentalPerioChart $e): bool => $e->id !== $activeExam->id);
        }

        return view('dental.perio.index', [
            'patient' => $patient,
            'exams' => $exams,
            'activeExam' => $activeExam,
            'compareExam' => $compareExam,
            'upperTeeth' => DentalPerioChart::ADULT_UPPER,
            'lowerTeeth' => DentalPerioChart::ADULT_LOWER,
        ]);
    }

    public function store(Request $request, User $patient, DentalClinicContext $context): RedirectResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'recorded_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'measurements' => ['required', 'array'],
        ]);

        $computed = DentalPerioChart::sanitizeAndCompute($validated['measurements']);

        $chart = DentalPerioChart::create([
            'hospital_id' => $context->clinicId(),
            'patient_id' => $patient->id,
            'doctor_id' => $context->resolveDoctorForUser($request->user())?->id,
            'recorded_at' => ! empty($validated['recorded_at']) ? Carbon::parse($validated['recorded_at']) : now(),
            'measurements' => $computed['measurements'],
            'bop_percentage' => $computed['bop_percentage'],
            'plaque_percentage' => $computed['plaque_percentage'],
            'max_depth_mm' => $computed['max_depth_mm'],
            'sites_ge_4mm' => $computed['sites_ge_4mm'],
            'sites_ge_6mm' => $computed['sites_ge_6mm'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('dental.perio.index', ['patient' => $patient->id, 'exam_id' => $chart->id])
            ->with('dental_success', __('dental.perio.saved'));
    }

    public function pdf(DentalPerioChart $perioChart, DentalClinicContext $context)
    {
        $this->authorize('view', $perioChart);
        $perioChart->load(['patient', 'doctor.user']);

        $pdf = Pdf::loadView('dental.pdf.perio-chart', [
            'clinic' => $context->clinic,
            'exam' => $perioChart,
            'upperTeeth' => DentalPerioChart::ADULT_UPPER,
            'lowerTeeth' => DentalPerioChart::ADULT_LOWER,
            'locale' => app()->getLocale(),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('perio-chart-'.$perioChart->id.'.pdf');
    }

    public function destroy(DentalPerioChart $perioChart, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('delete', $perioChart);
        $patientId = $perioChart->patient_id;
        $perioChart->delete();

        return redirect()
            ->route('dental.perio.index', $patientId)
            ->with('dental_success', __('dental.settings.deleted'));
    }
}
