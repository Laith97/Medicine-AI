<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalMedicalHistory;
use App\Models\Hospital;
use App\Services\Dental\DentalIntakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicDentalIntakeController extends Controller
{
    public function show(string $token)
    {
        [$history, $clinic, $patient] = $this->resolveToken($token);

        $locale = (string) session('dental_locale', 'en');
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'en';

        $highRisk = array_keys(array_filter(DentalMedicalHistory::CONDITIONS, fn ($level) => $level === 'high'));
        $moderate = array_keys(array_filter(DentalMedicalHistory::CONDITIONS, fn ($level) => $level === 'moderate'));

        return view('dental.public.intake', [
            'history' => $history,
            'clinic' => $clinic,
            'patient' => $patient,
            'locale' => $locale,
            'highRisk' => $highRisk,
            'moderate' => $moderate,
            'activeFlags' => $history->activeFlags(),
        ]);
    }

    public function store(Request $request, string $token, DentalIntakeService $intakeService): RedirectResponse
    {
        [$history] = $this->resolveToken($token);

        $validated = $request->validate([
            'conditions' => ['nullable', 'array'],
            'conditions.*' => [Rule::in(array_keys(DentalMedicalHistory::CONDITIONS))],
            'allergies_text' => ['nullable', 'string', 'max:500'],
            'current_medications' => ['nullable', 'string', 'max:2000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:160'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'physician_name' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $intakeService->saveHistory(
            $history,
            $validated,
            null,
            false,
            $request->ip()
        );

        return redirect()
            ->route('dental.intake.show', ['token' => $token])
            ->with('intake_success', true);
    }

    /**
     * @return array{0: DentalMedicalHistory, 1: Hospital, 2: \App\Models\User}
     */
    private function resolveToken(string $token): array
    {
        abort_if(trim($token) === '', 404);

        $history = DentalMedicalHistory::with('patient')
            ->where('intake_token', $token)
            ->first();

        abort_if(! $history || ! $history->hasValidIntakeToken() || ! $history->patient, 404);

        $clinic = Hospital::find($history->hospital_id);
        abort_if(! $clinic || ! $clinic->isDental() || ! $clinic->is_active, 404);

        return [$history, $clinic, $history->patient];
    }
}
