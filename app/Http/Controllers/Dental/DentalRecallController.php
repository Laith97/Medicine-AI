<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Dental\DentalRecallLog;
use App\Models\User;
use App\Services\Dental\DentalReminderService;
use App\Support\DentalClinicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DentalRecallController extends Controller
{
    public function index(Request $request, DentalClinicContext $context, DentalReminderService $reminderService)
    {
        $clinic = $context->clinic;
        $locale = (string) session('dental_locale', 'en');
        $locale = in_array($locale, ['en', 'ar'], true) ? $locale : 'en';

        $defaultMonths = (int) ($clinic->recall_interval_months ?: 6);
        $months = $request->filled('months')
            ? max(1, min(36, (int) $request->query('months')))
            : $defaultMonths;
        $search = trim((string) $request->query('q', ''));

        $dueRecalls = $reminderService->dueRecalls($clinic, $months, $search, $locale);
        $dueFollowUps = $reminderService->dueDoctorNoteFollowUps($clinic, $search, $locale);

        $doctorIds = $context->clinicDoctorIds();
        $upcomingAppointments = empty($doctorIds)
            ? collect()
            : Appointment::with(['patient', 'doctor.user'])
                ->whereIn('doctor_id', $doctorIds)
                ->where('appointment_date', '>=', now())
                ->where('appointment_date', '<=', now()->copy()->addHours(24))
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderBy('appointment_date')
                ->get();

        $recentLogs = DentalRecallLog::with(['patient', 'sender', 'appointment'])
            ->forClinic($clinic)
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('dental.recalls.index', compact(
            'clinic',
            'months',
            'search',
            'dueRecalls',
            'dueFollowUps',
            'upcomingAppointments',
            'recentLogs'
        ));
    }

    public function sendSms(
        Request $request,
        User $patient,
        DentalClinicContext $context,
        DentalReminderService $reminderService
    ): RedirectResponse {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        if (trim((string) ($patient->phone ?? '')) === '') {
            return back()->with('dental_error', __('dental.recalls.no_phone'));
        }

        $locale = (string) session('dental_locale', 'en');
        $log = $reminderService->sendRecallSms(
            $context->clinic,
            $patient,
            $request->user(),
            $validated['message'] ?? null,
            in_array($locale, ['en', 'ar'], true) ? $locale : 'en'
        );

        if ($log->status === 'sent') {
            return back()->with('dental_success', __('dental.recalls.sms_sent'));
        }

        return back()->with('dental_error', __('dental.recalls.sms_failed'));
    }

    public function logOutreach(
        Request $request,
        User $patient,
        DentalClinicContext $context,
        DentalReminderService $reminderService
    ): RedirectResponse {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'channel' => ['required', Rule::in(['whatsapp', 'phone', 'email', 'sms'])],
            'status' => ['required', Rule::in(['logged', 'booked', 'declined'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reminderService->logManualOutreach(
            $context->clinic,
            $patient,
            $validated['channel'],
            $validated['status'],
            $validated['notes'] ?? null,
            $request->user()
        );

        return back()->with('dental_success', __('dental.settings.saved'));
    }

    public function runReminders(
        DentalClinicContext $context,
        DentalReminderService $reminderService
    ): RedirectResponse {
        $result = $reminderService->sendUpcomingAppointmentReminders($context->clinic);

        return back()->with('dental_success', __('dental.recalls.run_summary', $result));
    }
}
