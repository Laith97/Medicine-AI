<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalAppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalSchedulingService;
use App\Services\NotificationService;
use App\Support\DentalClinicContext;
use App\Support\WhatsAppLink;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicDentalBookingController extends Controller
{
    private function resolveDentalClinic(string $slug): Hospital
    {
        return Hospital::query()
            ->where('slug', $slug)
            ->where('clinic_type', 'dental')
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function show(string $clinic_slug)
    {
        $clinic = $this->resolveDentalClinic($clinic_slug);
        $doctors = (new DentalClinicContext($clinic))->clinicDoctors();
        $bookedAppointment = session('dental_booked_appointment');
        $whatsappClinicUrl = WhatsAppLink::clinicInquiry($clinic, app()->getLocale());

        return view('dental.public.book', compact('clinic', 'doctors', 'bookedAppointment', 'whatsappClinicUrl'));
    }

    public function slots(Request $request, string $clinic_slug): JsonResponse
    {
        $clinic = $this->resolveDentalClinic($clinic_slug);

        $validated = $request->validate([
            'doctor_id' => ['required', 'integer'],
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $doctor = (new DentalClinicContext($clinic))->clinicDoctors()->firstWhere('id', (int) $validated['doctor_id']);
        abort_if(! $doctor, 404);

        $slots = app(DentalSchedulingService::class)->availableSlots($doctor, $validated['date'])->values()->all();

        return response()->json([
            'success' => true,
            'date' => $validated['date'],
            'slots' => $slots,
        ]);
    }

    public function store(Request $request, string $clinic_slug)
    {
        $clinic = $this->resolveDentalClinic($clinic_slug);

        $validated = $request->validate([
            'doctor_id' => ['required', 'integer'],
            'appointment_date' => ['required', 'date', 'after_or_equal:now'],
            'patient_name' => ['required', 'string', 'max:255'],
            'patient_phone' => ['required', 'string', 'max:40'],
            'patient_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $doctor = (new DentalClinicContext($clinic))->clinicDoctors()->firstWhere('id', (int) $validated['doctor_id']);
        if (! $doctor) {
            return back()->withErrors(['doctor_id' => __('dental.booking.invalid_doctor')])->withInput();
        }

        $start = Carbon::parse($validated['appointment_date']);
        $targetDateTime = $start->toDateTimeString();

        $appointment = DB::transaction(function () use ($doctor, $start, $targetDateTime, $validated) {
            $availableSlot = app(DentalSchedulingService::class)->availableSlots($doctor, $start->toDateString())
                ->first(fn (array $slot): bool => ($slot['datetime'] ?? '') === $targetDateTime);

            if (! $availableSlot) {
                return null;
            }

            $end = Carbon::parse($start->toDateString().' '.$availableSlot['end_time']);
            $duration = max(15, (int) $start->diffInMinutes($end));

            if ($doctor->hasAppointmentConflict($start, $end)) {
                return null;
            }

            $guestEmail = ! empty($validated['patient_email'])
                ? $validated['patient_email']
                : ('guest.'.preg_replace('/\D+/', '', $validated['patient_phone']).'.'.Str::lower(Str::random(4)).'@dental.local');

            $autoApprove = (bool) $doctor->auto_approve_appointments;

            return Appointment::create([
                'doctor_id' => $doctor->id,
                'patient_id' => null,
                'appointment_date' => $start,
                'appointment_end' => $end,
                'duration' => $duration,
                'status' => $autoApprove ? DentalAppointmentStatus::Confirmed->value : DentalAppointmentStatus::Pending->value,
                'confirmed_at' => $autoApprove ? now() : null,
                'appointment_type' => 'in_person',
                'reason' => $validated['notes'] ?? 'Dental Consultation',
                'patient_notes' => $validated['notes'] ?? null,
                'guest_name' => $validated['patient_name'],
                'guest_phone' => $validated['patient_phone'],
                'guest_email' => $guestEmail,
                'is_verified' => false,
            ]);
        });

        if (! $appointment) {
            return back()->withErrors(['appointment_date' => __('dental.booking.slot_unavailable')])->withInput();
        }

        $this->notifyClinicAboutBooking($doctor, $appointment, $clinic);

        return redirect()
            ->route('dental.book.show', ['clinic_slug' => $clinic->slug])
            ->with('dental_booked_appointment', [
                'appointment_number' => $appointment->appointment_number,
                'date' => $start->format('Y-m-d g:i A'),
                'doctor_name' => $doctor->user?->name ?? '',
            ]);
    }

    /**
     * Create an in-app notification for the clinic doctor about a new public booking.
     */
    private function notifyClinicAboutBooking($doctor, Appointment $appointment, Hospital $clinic): void
    {
        try {
            $recipients = collect([$doctor->user])
                ->filter()
                ->merge(
                    User::query()
                        ->where('hospital_id', $clinic->id)
                        ->where('role', 'hospital_admin')
                        ->get()
                )
                ->unique('id');

            $statusLabel = $appointment->status === DentalAppointmentStatus::Confirmed->value
                ? __('dental.statuses.confirmed')
                : __('dental.statuses.pending');

            $service = app(NotificationService::class);

            foreach ($recipients->filter() as $recipient) {
                $service->createNotification($recipient, [
                    'type' => 'appointment',
                    'title' => __('dental.notifications.types.appointment_booked'),
                    'message' => trim(($appointment->patient_name ?: __('dental.common.patient_fallback')).' · '
                        .($appointment->appointment_date?->format('Y-m-d H:i') ?? '').' · '.$statusLabel),
                    'icon' => 'calendar',
                    'action_url' => route('dental.appointments.index'),
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
