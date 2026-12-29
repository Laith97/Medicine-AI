<?php

namespace App\Livewire\Dental;

use App\Livewire\Dental\Concerns\InteractsWithDentalClinic;
use App\Models\Appointment;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalToothRecord;
use App\Support\WhatsAppLink;
use Livewire\Component;

class TodayOverview extends Component
{
    use InteractsWithDentalClinic;

    public string $feedback = '';

    public function updateStatus(int $appointmentId, string $status): void
    {
        if ($this->transitionAppointmentStatus($appointmentId, $status)) {
            $this->feedback = __('dental.settings.saved');
        }
    }

    public function render()
    {
        $ctx = $this->context();
        $clinic = $ctx->clinic;
        $doctorIds = $ctx->clinicDoctorIds();
        $locale = $this->applyDentalLocale();

        $yesterday = now()->subDay()->toDateString();
        $paymentEventsTotal = (float) DentalInstallmentPayment::forClinic($clinic)
            ->whereDate('paid_at', $yesterday)
            ->sum('amount');
        $legacyPaymentsTotal = (float) DentalInstallment::forClinic($clinic)
            ->whereDoesntHave('payments')
            ->whereDate('paid_at', $yesterday)
            ->sum('paid_amount');
        $yesterdayRevenue = round($paymentEventsTotal + $legacyPaymentsTotal, 2);

        $yesterdayTreatments = DentalToothRecord::forClinic($clinic)
            ->where('status', 'completed')
            ->whereDate('completed_at', $yesterday)
            ->count();

        $todayAppointments = empty($doctorIds)
            ? collect()
            : Appointment::with(['patient.patientData', 'doctor.user'])
                ->whereIn('doctor_id', $doctorIds)
                ->whereDate('appointment_date', today())
                ->orderBy('appointment_date')
                ->get();

        $inClinicCount = $todayAppointments->where('status', 'checked_in')->count();

        $rows = $todayAppointments->map(function (Appointment $apt) use ($clinic, $locale) {
            $allergies = $apt->patient?->patientData?->allergies ?? [];
            $isBirthday = $apt->patient?->date_of_birth
                && $apt->patient->date_of_birth->format('m-d') === today()->format('m-d');

            $reviewUrl = $apt->patient
                ? WhatsAppLink::postVisitReview($apt->patient, $clinic, $locale)
                : WhatsAppLink::postVisitReviewForPhone(
                    $apt->patient_phone,
                    $apt->patient_name ?: __('dental.common.patient_fallback'),
                    $clinic,
                    $locale
                );

            return [
                'appointment' => $apt,
                'allergies' => is_array($allergies) ? array_values(array_filter($allergies)) : [],
                'is_birthday' => (bool) $isBirthday,
                'wa_reminder' => WhatsAppLink::appointmentReminder($apt, $clinic, $locale),
                'wa_review' => $reviewUrl,
            ];
        });

        return view('livewire.dental.today-overview', [
            'clinic' => $clinic,
            'yesterdayRevenue' => $yesterdayRevenue,
            'yesterdayTreatments' => $yesterdayTreatments,
            'todayCount' => $todayAppointments->count(),
            'inClinicCount' => $inClinicCount,
            'rows' => $rows,
            'bookingUrl' => route('dental.book.show', ['clinic_slug' => $clinic->slug]),
        ]);
    }
}
