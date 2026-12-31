<?php

namespace App\Livewire\Dental;

use App\Enums\Dental\DentalAppointmentStatus;
use App\Livewire\Dental\Concerns\InteractsWithDentalClinic;
use App\Models\Appointment;
use App\Models\Dental\DentalChair;
use App\Models\Dental\DentalScheduleBlock;
use App\Models\Doctor;
use App\Services\Dental\DentalSchedulingService;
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

    public string $patientSearch = '';

    public string $newPatientId = '';

    public string $newDoctorId = '';

    public string $newChairId = '';

    public string $newTime = '10:00';

    public int $newDuration = 30;

    public string $newReason = '';

    // Edit / Reschedule Modal
    public ?int $editingAppointmentId = null;

    public string $editDoctorId = '';

    public string $editChairId = '';

    public string $editDate = '';

    public string $editTime = '';

    public int $editDuration = 30;

    public string $editReason = '';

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
        $this->patientSearch = '';
        if ($doctorId) {
            $this->newDoctorId = (string) $doctorId;
        }
        if ($time) {
            $this->newTime = $time;
        }
        $this->newChairId = '';
        $this->showCreateModal = true;
    }

    public function openEditModal(int $appointmentId): void
    {
        $ctx = $this->context('appointments');
        $this->resetValidation();
        $appointment = Appointment::whereIn('doctor_id', $ctx->clinicDoctorIds())->findOrFail($appointmentId);

        $this->editingAppointmentId = $appointment->id;
        $this->editDoctorId = (string) $appointment->doctor_id;
        $this->editChairId = $appointment->chair_id ? (string) $appointment->chair_id : '';
        $this->editDate = $appointment->appointment_date?->toDateString() ?: today()->toDateString();
        $this->editTime = $appointment->appointment_date?->format('H:i') ?: '10:00';
        $this->editDuration = max(10, (int) ($appointment->duration ?: 30));
        $this->editReason = (string) ($appointment->reason ?? '');
    }

    public function closeEditModal(): void
    {
        $this->editingAppointmentId = null;
        $this->resetValidation();
    }

    public function updateStatus(int $appointmentId, string $status): void
    {
        if ($this->transitionAppointmentStatus($appointmentId, $status)) {
            $this->flashMessage = __('dental.statuses.'.$status);
        }
    }

    public function convertGuestToPatient(int $appointmentId): void
    {
        $this->applyDentalLocale();

        $patient = $this->convertGuestAppointment($appointmentId);
        if ($patient) {
            $this->flashMessage = __('dental.appointments.guest_converted', ['name' => $patient->name]);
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
            'newChairId' => ['nullable', 'integer'],
        ]);

        abort_unless(in_array((int) $this->newDoctorId, $doctorIds, true), 403);
        $patient = $ctx->clinicPatientsQuery()->findOrFail((int) $this->newPatientId);
        $doctor = Doctor::with('user')->findOrFail((int) $this->newDoctorId);

        $start = Carbon::parse($this->selectedDate.' '.$this->newTime);
        $end = $start->copy()->addMinutes($this->newDuration);

        $scheduling = app(DentalSchedulingService::class);

        if ($scheduling->hasScheduleBlockConflict($doctor, $start, $end)) {
            $this->addError('newTime', __('dental.appointments.blocked_slot'));

            return;
        }

        $chair = null;
        if ($this->newChairId !== '') {
            $chair = DentalChair::forClinic($ctx->clinic)->find((int) $this->newChairId);
            if (! $chair || ! $chair->is_active) {
                $this->addError('newChairId', __('dental.schedule.chair_invalid'));

                return;
            }
            if ($scheduling->hasChairConflict($chair->id, $start, $end)) {
                $this->addError('newChairId', __('dental.appointments.chair_conflict'));
                $this->addError('newTime', __('dental.appointments.chair_conflict'));

                return;
            }
        }

        $created = DB::transaction(function () use ($doctor, $patient, $start, $end, $chair) {
            if ($doctor->hasAppointmentConflict($start, $end) || $doctor->hasPatientAppointmentConflict($start, $end, $patient->id)) {
                return null;
            }

            return Appointment::create([
                'doctor_id' => $doctor->id,
                'chair_id' => $chair?->id,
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
        $this->patientSearch = '';
        $this->newPatientId = '';
        $this->newReason = '';
        $this->flashMessage = __('dental.settings.saved');
    }

    public function updateAppointment(): void
    {
        if (! $this->editingAppointmentId) {
            return;
        }

        $ctx = $this->context('appointments');
        $this->applyDentalLocale();
        $doctorIds = $ctx->clinicDoctorIds();

        $this->validate([
            'editDoctorId' => ['required', 'integer'],
            'editDate' => ['required', 'date'],
            'editTime' => ['required'],
            'editDuration' => ['required', 'integer', 'min:10', 'max:240'],
            'editReason' => ['nullable', 'string', 'max:500'],
            'editChairId' => ['nullable', 'integer'],
        ]);

        abort_unless(in_array((int) $this->editDoctorId, $doctorIds, true), 403);
        $appointment = Appointment::whereIn('doctor_id', $doctorIds)->findOrFail($this->editingAppointmentId);
        $doctor = Doctor::with('user')->findOrFail((int) $this->editDoctorId);

        $start = Carbon::parse($this->editDate.' '.$this->editTime);
        $end = $start->copy()->addMinutes($this->editDuration);

        $scheduling = app(DentalSchedulingService::class);

        if ($scheduling->hasScheduleBlockConflict($doctor, $start, $end)) {
            $this->addError('editTime', __('dental.appointments.blocked_slot'));

            return;
        }

        $chair = null;
        if ($this->editChairId !== '') {
            $chair = DentalChair::forClinic($ctx->clinic)->find((int) $this->editChairId);
            if (! $chair || ! $chair->is_active) {
                $this->addError('editChairId', __('dental.schedule.chair_invalid'));

                return;
            }
            if ($scheduling->hasChairConflict($chair->id, $start, $end, $appointment->id)) {
                $this->addError('editChairId', __('dental.appointments.chair_conflict'));
                $this->addError('editTime', __('dental.appointments.chair_conflict'));

                return;
            }
        }

        $updated = DB::transaction(function () use ($appointment, $doctor, $start, $end, $chair) {
            if ($doctor->hasAppointmentConflict($start, $end, null, $appointment->id)) {
                return false;
            }

            if ($appointment->patient_id && $doctor->hasPatientAppointmentConflict($start, $end, $appointment->patient_id, $appointment->id)) {
                return false;
            }

            $appointment->update([
                'doctor_id' => $doctor->id,
                'chair_id' => $chair?->id,
                'appointment_date' => $start,
                'appointment_end' => $end,
                'duration' => $this->editDuration,
                'reason' => $this->editReason ?: 'Dental Visit',
            ]);

            return true;
        });

        if (! $updated) {
            $this->addError('editTime', __('dental.appointments.slot_conflict'));

            return;
        }

        $this->editingAppointmentId = null;
        $this->selectedDate = $this->editDate;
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

        $search = trim($this->patientSearch);
        $patients = $ctx->clinicPatientsQuery()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(25)
            ->get(['id', 'name', 'phone']);

        if ($this->newPatientId !== '' && ! $patients->contains('id', (int) $this->newPatientId)) {
            $selectedPatient = $ctx->clinicPatientsQuery()->whereKey((int) $this->newPatientId)->first(['id', 'name', 'phone']);
            if ($selectedPatient) {
                $patients->prepend($selectedPatient);
            }
        }

        $activeDate = Carbon::parse($this->selectedDate ?: today()->toDateString());

        $dateBlocks = DentalScheduleBlock::forClinic($clinic)
            ->with('doctor.user')
            ->whereDate('block_date', $activeDate->toDateString())
            ->orderBy('start_time')
            ->get();

        $chairs = app(DentalSchedulingService::class)->activeChairs($clinic);

        $appointments = empty($doctorIds)
            ? collect()
            : Appointment::with(['patient.patientData', 'doctor.user', 'chair'])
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
            'dateBlocks' => $dateBlocks,
            'chairs' => $chairs,
            'activeDateLabel' => $activeDate->locale($locale)->isoFormat('LL'),
        ]);
    }
}
