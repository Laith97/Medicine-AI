<?php

namespace App\Livewire\Dental\Concerns;

use App\Enums\Dental\DentalAppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Support\DentalClinicContext;
use App\Support\DentalPermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait InteractsWithDentalClinic
{
    protected function context(string ...$features): DentalClinicContext
    {
        $user = Auth::user();
        abort_if(! $user, 403);
        abort_if($user->is_active === false, 403, 'Access denied. Your account has been deactivated.');

        foreach ($features as $feature) {
            abort_unless(DentalPermissions::can($user, $feature), 403, 'Access denied for your role.');
        }

        $clinic = $user->resolveDentalClinic();
        abort_if(! $clinic, 403);

        return new DentalClinicContext($clinic);
    }

    protected function applyDentalLocale(): string
    {
        $locale = (string) session('dental_locale', 'en');
        if (! in_array($locale, ['en', 'ar'], true)) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        return $locale;
    }

    protected function transitionAppointmentStatus(int $appointmentId, string $status): ?Appointment
    {
        if (! in_array($status, DentalAppointmentStatus::values(), true)) {
            return null;
        }

        $ctx = $this->context('appointments');
        $doctorIds = $ctx->clinicDoctorIds();
        if (empty($doctorIds)) {
            return null;
        }

        $appointment = Appointment::whereIn('doctor_id', $doctorIds)->findOrFail($appointmentId);
        $updates = ['status' => $status];

        if ($status === DentalAppointmentStatus::Confirmed->value) {
            $updates['confirmed_at'] = now();
        } elseif ($status === DentalAppointmentStatus::Completed->value) {
            $updates['completed_at'] = now();
        } elseif ($status === DentalAppointmentStatus::Cancelled->value) {
            $updates['cancelled_at'] = now();
        }

        $appointment->update($updates);

        return $appointment;
    }

    protected function convertGuestAppointment(int $appointmentId): ?User
    {
        $ctx = $this->context('appointments', 'patients');
        $doctorIds = $ctx->clinicDoctorIds();
        if (empty($doctorIds)) {
            return null;
        }

        $appointment = Appointment::with('doctor')
            ->whereIn('doctor_id', $doctorIds)
            ->findOrFail($appointmentId);

        if ($appointment->patient_id !== null) {
            return $appointment->patient;
        }

        return DB::transaction(function () use ($appointment, $ctx) {
            $locked = Appointment::with('doctor')->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($locked->patient_id !== null) {
                return $locked->patient;
            }

            $guestPhone = trim((string) ($locked->guest_phone ?? ''));
            $guestDigits = preg_replace('/\D+/', '', $guestPhone) ?? '';
            $guestEmail = strtolower(trim((string) ($locked->guest_email ?? '')));
            $hasRealEmail = $guestEmail !== '' && filter_var($guestEmail, FILTER_VALIDATE_EMAIL) && ! str_ends_with($guestEmail, '@dental.local');

            $patient = null;

            if ($guestPhone !== '' || $hasRealEmail) {
                $candidates = $ctx->clinicPatientsQuery()
                    ->where(function ($query) use ($guestPhone, $guestEmail, $hasRealEmail) {
                        if ($guestPhone !== '') {
                            $query->where('phone', $guestPhone);
                        }
                        if ($hasRealEmail) {
                            $method = $guestPhone !== '' ? 'orWhere' : 'where';
                            $query->{$method}('email', $guestEmail);
                        }
                    })
                    ->get();

                $patient = $candidates->first();

                if (! $patient && $guestDigits !== '') {
                    $patient = $ctx->clinicPatientsQuery()
                        ->whereNotNull('phone')
                        ->where('phone', '!=', '')
                        ->get(['id', 'name', 'phone', 'email', 'hospital_id', 'role'])
                        ->first(function (User $u) use ($guestDigits): bool {
                            $digits = preg_replace('/\D+/', '', (string) $u->phone) ?? '';

                            return $digits !== '' && $digits === $guestDigits;
                        });
                }
            }

            if (! $patient) {
                $emailTaken = $hasRealEmail && User::where('email', $guestEmail)->exists();
                $email = ($hasRealEmail && ! $emailTaken)
                    ? $guestEmail
                    : 'patient.'.$ctx->clinicId().'.'.($guestDigits !== '' ? $guestDigits : Str::lower(Str::random(8))).'.'.Str::lower(Str::random(4)).'@dental.local';

                $patient = User::create([
                    'name' => trim((string) ($locked->guest_name ?: __('dental.common.patient_fallback'))),
                    'email' => $email,
                    'phone' => $guestPhone !== '' ? $guestPhone : null,
                    'role' => 'patient',
                    'hospital_id' => $ctx->clinicId(),
                    'primary_doctor_id' => $locked->doctor?->user_id,
                    'password' => Hash::make(Str::random(24)),
                ]);
            }

            $locked->update(['patient_id' => $patient->id]);

            return $patient;
        });
    }
}
