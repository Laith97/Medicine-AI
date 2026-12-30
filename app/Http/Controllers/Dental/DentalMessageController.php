<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Services\SmsService;
use App\Support\DentalClinicContext;
use App\Support\WhatsAppLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DentalMessageController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $clinic = $context->clinic;
        $doctorIds = $context->clinicDoctorIds();
        $locale = (string) session('dental_locale', 'en');
        $locale = in_array($locale, ['en', 'ar'], true) ? $locale : 'en';

        $patients = $context->clinicPatientsQuery()
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $appointments = empty($doctorIds)
            ? collect()
            : Appointment::with(['patient', 'doctor.user'])
                ->whereIn('doctor_id', $doctorIds)
                ->where('appointment_date', '>=', now()->startOfDay())
                ->orderBy('appointment_date')
                ->limit(20)
                ->get();

        $appointmentRows = $appointments->map(function (Appointment $appointment) use ($clinic, $locale) {
            $phone = $appointment->patient_phone;
            $reminderText = WhatsAppLink::appointmentReminderMessage($appointment, $clinic, $locale);

            return [
                'appointment' => $appointment,
                'patient_name' => $appointment->patient_name,
                'patient_phone' => $phone,
                'reminder_text' => $reminderText,
                'whatsapp_url' => WhatsAppLink::buildUrl($phone, $reminderText),
            ];
        });

        $smsLogs = DB::table('sms_send_logs')
            ->where('hospital_id', $context->clinicId())
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $selectedPatient = null;
        if ($request->filled('patient_id')) {
            $patientId = (int) $request->query('patient_id');
            $candidate = User::find($patientId);
            if ($candidate && $context->canAccessPatient($candidate)) {
                $selectedPatient = $candidate;
            }
        }

        return view('dental.messages.index', [
            'clinic' => $clinic,
            'patients' => $patients,
            'appointmentRows' => $appointmentRows,
            'smsLogs' => $smsLogs,
            'selectedPatient' => $selectedPatient,
        ]);
    }

    public function sendSms(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'message' => ['required', 'string', 'max:500'],
            'patient_id' => ['nullable', 'integer', Rule::in($patientIds)],
        ]);

        $doctor = $context->resolveDoctorForUser($request->user());

        $options = [
            'hospital_id' => $context->clinicId(),
            'context' => 'dental_message',
            'context_id' => $validated['patient_id'] ?? null,
        ];

        if ($doctor) {
            $options['doctor_id'] = (int) $doctor->user_id;
        }

        $smsService = app(SmsService::class);
        $provider = 'log';
        $level = 'system';

        try {
            $provider = $smsService->getSystemProviderPublic();
            if (! empty($context->clinic->sms_provider)) {
                $provider = (string) $context->clinic->sms_provider;
                $level = 'hospital';
            } elseif ($doctor && ! empty($doctor->sms_provider)) {
                $provider = (string) $doctor->sms_provider;
                $level = 'doctor';
            }

            $result = $smsService->send($validated['phone'], $validated['message'], $options);
        } catch (\Throwable $e) {
            report($e);
            $result = ['success' => false, 'message' => __('dental.messages.sms_failed')];
        }

        $success = ! empty($result['success']);

        try {
            DB::table('sms_send_logs')->insert([
                'recipient' => substr($validated['phone'], 0, 20),
                'message' => $validated['message'],
                'context_type' => 'dental_message',
                'context_id' => $validated['patient_id'] ?? null,
                'doctor_id' => $doctor ? (int) $doctor->user_id : null,
                'hospital_id' => $context->clinicId(),
                'selected_provider' => substr($provider, 0, 50),
                'selection_level' => $level,
                'success' => $success,
                'fallback_used' => false,
                'error_message' => $success ? null : ($result['message'] ?? null),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        if ($success) {
            return back()
                ->withInput()
                ->with('dental_success', __('dental.messages.sms_sent'));
        }

        return back()
            ->withInput()
            ->with('dental_error', $result['message'] ?? __('dental.messages.sms_failed'));
    }
}
