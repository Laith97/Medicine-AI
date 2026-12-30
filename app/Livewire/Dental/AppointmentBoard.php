<?php

namespace App\Livewire\Dental;

use App\Enums\Dental\DentalAppointmentStatus;
use App\Livewire\Dental\Concerns\InteractsWithDentalClinic;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Support\WhatsAppLink;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AppointmentBoard extends Component
{
    use InteractsWithDentalClinic;

    public string $viewMode = 'calendar';

    public string $selectedDate = '';

    public string $selectedDoctorId = '';

    public bool $showCreateModal = false;

    public string $newPatientId = '';

    public string $newDoctorId = '';

    public string $newTime = '10:00';

    public int $newDuration = 30;

    public string $newReason = '';

    public string $flashMessage = '';

    public function mount(): void
    {
        $this->selectedDate = today()->toDateString();
        $ctx = $this->context('appointments');
        $defaultDoc = $ctx->resolveDoctorForUser(Auth::user());
        if ($defaultDoc) {
            $this->newDoctorId = (string) $defaultDoc->id;
        }
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['calendar', 'week', 'list'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function previousPeriod(): void
    {
        $current = Carbon::parse($this->selectedDate ?: today()->toDateString());
        $this->selectedDate = ($this->viewMode === 'week' ? $current->subWeek() : $current->subDay())->toDateString();
    }

    public function goToday(): void
    {
        $this->selectedDate = today()->toDateString();
    }

    public function nextPeriod(): void
    {
        $current = Carbon::parse($this->selectedDate ?: today()->toDateString());
        $this->selectedDate = ($this->viewMode === 'week' ? $current->addWeek() : $current->addDay())->toDateString();
    }

    public function selectDay(string $date): void
    {
        $this->selectedDate = Carbon::parse($date)->toDateString();
        $this->viewMode = 'calendar';
    }

    public function openCreateAt(?int $doctorId = null, ?string $time = null): void
    {
        $this->resetValidation();
        if ($doctorId) {
            $this->newDoctorId = (string) $doctorId;
        }
        if ($time) {
            $this->newTime = $time;
        }
        $this->showCreateModal = true;
    }

    public function updateStatus(int $appointmentId, string $status): void
    {
        if ($this->transitionAppointmentStatus($appointmentId, $status)) {
            $this->flashMessage = __('dental.statuses.'.$status);
        }
    }

    public function createAppointment(): void
    {
        $ctx = $this->context('appointments');
        $this->applyDentalLocale();
        $doctorIds = $ctx->clinicDoctorIds();

        $this->validate([
            'newPatientId' => ['required', 'integer'],
            'newDoctorId' => ['required', 'integer'],
            'selectedDate' => ['required', 'date'],
            'newTime' => ['required'],
            'newDuration' => ['required', 'integer', 'min:10', 'max:240'],
            'newReason' => ['nullable', 'string', 'max:500'],
        ]);

        abort_unless(in_array((int) $this->newDoctorId, $doctorIds, true), 403);
        $patient = $ctx->clinicPatientsQuery()->findOrFail((int) $this->newPatientId);
        $doctor = Doctor::findOrFail((int) $this->newDoctorId);

        $start = Carbon::parse($this->selectedDate.' '.$this->newTime);
        $end = $start->copy()->addMinutes($this->newDuration);

        $created = DB::transaction(function () use ($doctor, $patient, $start, $end) {
            if ($doctor->hasAppointmentConflict($start, $end) || $doctor->hasPatientAppointmentConflict($start, $end, $patient->id)) {
                return null;
            }

            return Appointment::create([
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'appointment_date' => $start,
                'appointment_end' => $end,
                'duration' => $this->newDuration,
                'status' => DentalAppointmentStatus::Pending->value,
                'appointment_type' => 'in_person',
                'reason' => $this->newReason ?: 'Dental Visit',
            ]);
        });

        if (! $created) {
            $this->addError('newTime', __('dental.appointments.slot_conflict'));

            return;
        }

        $this->showCreateModal = false;
        $this->newPatientId = '';
        $this->newReason = '';
        $this->flashMessage = __('dental.settings.saved');
    }

    public function render()
    {
        $ctx = $this->context('appointments');
        $clinic = $ctx->clinic;
        $locale = $this->applyDentalLocale();

        $doctors = $ctx->clinicDoctors();
        $doctorIds = $doctors->pluck('id')->all();
        $visibleDoctors = $this->selectedDoctorId !== ''
            ? $doctors->where('id', (int) $this->selectedDoctorId)->values()
            : $doctors;

        $patients = $ctx->clinicPatientsQuery()->orderBy('name')->limit(150)->get(['id', 'name', 'phone']);
        $activeDate = Carbon::parse($this->selectedDate ?: today()->toDateString());

        $appointments = empty($doctorIds)
            ? collect()
            : Appointment::with(['patient.patientData', 'doctor.user'])
                ->whereIn('doctor_id', $doctorIds)
                ->when($this->selectedDoctorId !== '', fn ($q) => $q->where('doctor_id', (int) $this->selectedDoctorId))
                ->whereDate('appointment_date', $activeDate->toDateString())
                ->orderBy('appointment_date')
                ->get()
                ->map(fn (Appointment $apt) => [
                    'appointment' => $apt,
                    'wa_reminder' => WhatsAppLink::appointmentReminder($apt, $clinic, $locale),
                ]);

        // Build per-doctor time grid slots (08:00–20:00 hourly) + off-hours bucket
        $timeSlots = [];
        for ($hour = 8; $hour <= 20; $hour++) {
            $timeSlots[] = sprintf('%02d:00', $hour);
        }

        $calendarGrid = [];
        $offHoursAppointments = collect();
        foreach ($appointments as $item) {
            $apt = $item['appointment'];
            $hour = $apt->appointment_date ? (int) $apt->appointment_date->format('G') : -1;
            if ($hour >= 8 && $hour <= 20) {
                $slotKey = sprintf('%02d:00', $hour);
                $calendarGrid[$slotKey][$apt->doctor_id][] = $item;
            } else {
                $offHoursAppointments->push($item);
            }
        }

        // Week calendar data (7 days containing selectedDate, starting Saturday/Sunday based on locale)
        $weekStart = $activeDate->copy()->startOfWeek($locale === 'ar' ? Carbon::SATURDAY : Carbon::SUNDAY);
        $weekEnd = $weekStart->copy()->addDays(6);
        $weekAppointments = ($this->viewMode === 'week' && ! empty($doctorIds))
            ? Appointment::with(['patient', 'doctor.user'])
                ->whereIn('doctor_id', $doctorIds)
                ->when($this->selectedDoctorId !== '', fn ($q) => $q->where('doctor_id', (int) $this->selectedDoctorId))
                ->whereBetween('appointment_date', [$weekStart->copy()->startOfDay(), $weekEnd->copy()->endOfDay()])
                ->orderBy('appointment_date')
                ->get()
                ->groupBy(fn (Appointment $apt) => $apt->appointment_date->toDateString())
            : collect();

        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);
            $key = $day->toDateString();
            $weekDays[] = [
                'date' => $key,
                'label' => $day->locale($locale)->isoFormat('ddd'),
                'day_num' => $day->format('j'),
                'is_today' => $day->isToday(),
                'is_selected' => $key === $activeDate->toDateString(),
                'items' => $weekAppointments->get($key, collect()),
            ];
        }

        return view('livewire.dental.appointment-board', [
            'clinic' => $clinic,
            'doctors' => $doctors,
            'visibleDoctors' => $visibleDoctors,
            'patients' => $patients,
            'appointments' => $appointments,
            'timeSlots' => $timeSlots,
            'calendarGrid' => $calendarGrid,
            'offHoursAppointments' => $offHoursAppointments,
            'weekDays' => $weekDays,
            'activeDateLabel' => $activeDate->locale($locale)->isoFormat('LL'),
        ]);
    }
}
