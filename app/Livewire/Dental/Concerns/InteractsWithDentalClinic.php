<?php

namespace App\Livewire\Dental\Concerns;

use App\Enums\Dental\DentalAppointmentStatus;
use App\Models\Appointment;
use App\Support\DentalClinicContext;
use Illuminate\Support\Facades\Auth;

trait InteractsWithDentalClinic
{
    protected function context(): DentalClinicContext
    {
        $clinic = Auth::user()?->resolveDentalClinic();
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

        $ctx = $this->context();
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
}
