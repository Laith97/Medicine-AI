<?php

namespace App\Services\Dental;

use App\Models\Appointment;
use App\Models\Dental\DentalRecallLog;
use App\Models\Dental\DentalToothRecord;
use App\Models\DoctorNote;
use App\Models\Hospital;
use App\Models\User;
use App\Services\SmsService;
use App\Support\DentalClinicContext;
use App\Support\WhatsAppLink;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DentalReminderService
{
    public function dueRecalls(
        Hospital $clinic,
        ?int $monthsOverride = null,
        string $search = '',
        string $locale = 'en'
    ): Collection {
        $months = max(1, min(36, $monthsOverride ?? (int) ($clinic->recall_interval_months ?: 6)));
        $cutoff = now()->subMonths($months);

        $context = new DentalClinicContext($clinic);
        $doctorIds = $context->clinicDoctorIds();
        $term = trim($search);

        $patients = $context->clinicPatientsQuery()
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->get(['id', 'name', 'phone', 'email']);

        if ($patients->isEmpty()) {
            return collect();
        }

        $patientIds = $patients->pluck('id')->all();

        $upcomingPatientIds = empty($doctorIds)
            ? []
            : Appointment::query()
                ->whereIn('doctor_id', $doctorIds)
                ->whereIn('patient_id', $patientIds)
                ->where('appointment_date', '>=', now())
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->pluck('patient_id')
                ->unique()
                ->all();

        $lastCompletedAppointments = empty($doctorIds)
            ? collect()
            : Appointment::query()
                ->whereIn('doctor_id', $doctorIds)
                ->whereIn('patient_id', $patientIds)
                ->where('status', 'completed')
                ->selectRaw('patient_id, max(appointment_date) as last_at')
                ->groupBy('patient_id')
                ->pluck('last_at', 'patient_id');

        $lastCompletedTreatments = DentalToothRecord::forClinic($clinic)
            ->whereIn('patient_id', $patientIds)
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->selectRaw('patient_id, max(completed_at) as last_at')
            ->groupBy('patient_id')
            ->pluck('last_at', 'patient_id');

        $latestLogs = DentalRecallLog::forClinic($clinic)
            ->whereIn('patient_id', $patientIds)
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('patient_id')
            ->map(fn (Collection $group) => $group->first());

        $upcomingLookup = array_flip($upcomingPatientIds);

        return $patients
            ->reject(fn (User $patient): bool => isset($upcomingLookup[$patient->id]))
            ->map(function (User $patient) use ($lastCompletedAppointments, $lastCompletedTreatments, $latestLogs, $cutoff, $clinic, $locale): ?array {
                $aptAt = $lastCompletedAppointments->get($patient->id);
                $txAt = $lastCompletedTreatments->get($patient->id);

                $candidates = array_filter([
                    $aptAt ? Carbon::parse($aptAt) : null,
                    $txAt ? Carbon::parse($txAt) : null,
                ]);

                if (empty($candidates)) {
                    return null;
                }

                usort($candidates, fn (Carbon $a, Carbon $b): int => $b->getTimestamp() <=> $a->getTimestamp());
                $lastVisitAt = $candidates[0];

                if ($lastVisitAt->gt($cutoff)) {
                    return null;
                }

                $message = WhatsAppLink::recallReminderMessage($patient, $clinic, $locale);

                return [
                    'patient' => $patient,
                    'last_visit_at' => $lastVisitAt,
                    'months_since_visit' => (int) floor($lastVisitAt->diffInMonths(now())),
                    'latest_log' => $latestLogs->get($patient->id),
                    'recall_message' => $message,
                    'whatsapp_url' => WhatsAppLink::buildUrl($patient->phone, $message),
                ];
            })
            ->filter()
            ->sortBy(fn (array $row): int => $row['last_visit_at']->getTimestamp())
            ->values();
    }

    /**
     * Due/overdue clinical follow-ups scheduled on DoctorNote.follow_up_date.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function dueDoctorNoteFollowUps(
        Hospital $clinic,
        string $search = '',
        string $locale = 'en'
    ): Collection {
        $context = new DentalClinicContext($clinic);
        $doctorUserIds = $context->clinicDoctorUserIds();
        if (empty($doctorUserIds)) {
            return collect();
        }

        $patientIds = $context->clinicPatientsQuery()->pluck('id')->all();
        if (empty($patientIds)) {
            return collect();
        }

        $term = trim($search);

        return DoctorNote::with(['patient', 'doctor'])
            ->whereIn('doctor_id', $doctorUserIds)
            ->whereIn('patient_id', $patientIds)
            ->where('follow_up_required', true)
            ->whereNotNull('follow_up_date')
            ->where('follow_up_date', '<=', now()->endOfDay())
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('title', 'like', "%{$term}%")
                        ->orWhere('note_text', 'like', "%{$term}%")
                        ->orWhereHas('patient', fn ($pq) => $pq->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('follow_up_date')
            ->get()
            ->map(function (DoctorNote $note) use ($clinic, $locale): array {
                $patient = $note->patient;
                $dueDate = $note->follow_up_date;
                $daysOverdue = $dueDate ? (int) max(0, now()->startOfDay()->diffInDays($dueDate->copy()->startOfDay(), true)) : 0;
                $isOverdue = $dueDate && $dueDate->copy()->startOfDay()->lt(now()->startOfDay());
                $message = $locale === 'ar'
                    ? "مرحباً {$patient->name}، نتابعكم بخصوص زيارة المتابعة في {$clinic->name}. يسعدنا ترتيب موعدكم القادم."
                    : "Hello {$patient->name}, this is a follow-up reminder from {$clinic->name} scheduled for {$dueDate->format('Y-m-d')}. Please contact us to schedule your follow-up visit.";

                return [
                    'note' => $note,
                    'patient' => $patient,
                    'follow_up_date' => $dueDate,
                    'days_overdue' => $isOverdue ? $daysOverdue : 0,
                    'message' => $message,
                    'whatsapp_url' => WhatsAppLink::buildUrl($patient?->phone, $message),
                ];
            })
            ->values();
    }

    /**
     * @return array{checked: int, sent: int, failed: int, skipped: int}
     */
    public function sendUpcomingAppointmentReminders(?Hospital $onlyClinic = null, bool $dryRun = false): array
    {
        $summary = [
            'checked' => 0,
            'sent' => 0,
            'failed' => 0,
            'skipped' => 0,
        ];

        $clinics = $onlyClinic
            ? collect([$onlyClinic])
            : Hospital::query()
                ->where('clinic_type', 'dental')
                ->where('is_active', true)
                ->where('auto_reminders_enabled', true)
                ->get();

        $smsService = app(SmsService::class);
        $windowStart = now();
        $windowEnd = now()->copy()->addHours(24);
        $twoHourCutoff = now()->copy()->addHours(2);

        foreach ($clinics as $clinic) {
            if (! $clinic->isDental() || ! $clinic->is_active || ! $clinic->auto_reminders_enabled) {
                continue;
            }

            $context = new DentalClinicContext($clinic);
            $doctorIds = $context->clinicDoctorIds();
            if (empty($doctorIds)) {
                continue;
            }

            $appointments = Appointment::with(['patient', 'doctor.user'])
                ->whereIn('doctor_id', $doctorIds)
                ->where('appointment_date', '>=', $windowStart)
                ->where('appointment_date', '<=', $windowEnd)
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderBy('appointment_date')
                ->get();

            foreach ($appointments as $appointment) {
                $summary['checked']++;

                $phone = trim((string) ($appointment->patient_phone ?? ''));
                if ($phone === '') {
                    $summary['skipped']++;
                    continue;
                }

                $reminderTypes = [];
                if ($appointment->appointment_date->lte($twoHourCutoff)) {
                    $reminderTypes[] = DentalRecallLog::TYPE_APPOINTMENT_2H;
                } elseif ($appointment->appointment_date->lte($windowEnd)) {
                    $reminderTypes[] = DentalRecallLog::TYPE_APPOINTMENT_24H;
                }

                $sentAny = false;

                foreach ($reminderTypes as $reminderType) {
                    $alreadyLogged = DentalRecallLog::forClinic($clinic)
                        ->where('appointment_id', $appointment->id)
                        ->where('reminder_type', $reminderType)
                        ->where('status', 'sent')
                        ->exists();

                    if ($alreadyLogged) {
                        continue;
                    }

                    $message = WhatsAppLink::appointmentReminderMessage($appointment, $clinic, 'en');
                    if ($reminderType === DentalRecallLog::TYPE_APPOINTMENT_2H) {
                        $message = 'Reminder: '.$message;
                    }

                    if ($dryRun) {
                        $summary['sent']++;
                        continue;
                    }

                    try {
                        $result = $smsService->send($phone, $message, [
                            'hospital_id' => $clinic->id,
                            'doctor_id' => $appointment->doctor?->user_id,
                            'context' => 'dental_'.$reminderType,
                            'context_id' => $appointment->id,
                        ]);
                        $success = ! empty($result['success']);
                    } catch (\Throwable $e) {
                        report($e);
                        $success = false;
                    }

                    DentalRecallLog::create([
                        'hospital_id' => $clinic->id,
                        'patient_id' => $appointment->patient_id,
                        'appointment_id' => $appointment->id,
                        'reminder_type' => $reminderType,
                        'channel' => 'sms',
                        'recipient' => substr($phone, 0, 160),
                        'message' => $message,
                        'status' => $success ? 'sent' : 'failed',
                        'sent_by' => null,
                        'sent_at' => now(),
                    ]);

                    if ($success) {
                        $sentAny = true;
                        $summary['sent']++;
                    } else {
                        $summary['failed']++;
                    }
                }

                if ($sentAny && ! $dryRun) {
                    $appointment->forceFill([
                        'reminder_sent' => true,
                        'reminder_sent_at' => now(),
                    ])->save();
                }
            }
        }

        return $summary;
    }

    public function sendRecallSms(
        Hospital $clinic,
        User $patient,
        ?User $actor = null,
        ?string $customMessage = null,
        string $locale = 'en'
    ): DentalRecallLog {
        $phone = trim((string) ($patient->phone ?? ''));
        $message = trim((string) $customMessage);
        if ($message === '') {
            $message = WhatsAppLink::recallReminderMessage($patient, $clinic, $locale);
        }

        $success = false;
        if ($phone !== '') {
            try {
                $context = new DentalClinicContext($clinic);
                $doctor = $context->resolveDoctorForUser($actor);

                $result = app(SmsService::class)->send($phone, $message, [
                    'hospital_id' => $clinic->id,
                    'doctor_id' => $doctor?->user_id,
                    'context' => 'dental_recall',
                    'context_id' => $patient->id,
                ]);
                $success = ! empty($result['success']);
            } catch (\Throwable $e) {
                report($e);
                $success = false;
            }
        }

        return DentalRecallLog::create([
            'hospital_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_id' => null,
            'reminder_type' => DentalRecallLog::TYPE_MANUAL_RECALL,
            'channel' => 'sms',
            'recipient' => $phone !== '' ? substr($phone, 0, 160) : null,
            'message' => $message,
            'status' => $success ? 'sent' : 'failed',
            'sent_by' => $actor?->id,
            'sent_at' => now(),
        ]);
    }

    public function logManualOutreach(
        Hospital $clinic,
        User $patient,
        string $channel,
        string $status,
        ?string $notes = null,
        ?User $actor = null
    ): DentalRecallLog {
        return DentalRecallLog::create([
            'hospital_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_id' => null,
            'reminder_type' => DentalRecallLog::TYPE_MANUAL_RECALL,
            'channel' => $channel,
            'recipient' => $patient->phone ? substr($patient->phone, 0, 160) : null,
            'message' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            'status' => $status,
            'sent_by' => $actor?->id,
            'sent_at' => now(),
        ]);
    }
}
