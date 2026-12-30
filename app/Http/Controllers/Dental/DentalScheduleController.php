<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\AvailabilitySlot;
use App\Support\DentalClinicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DentalScheduleController extends Controller
{
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function index(DentalClinicContext $context)
    {
        $doctors = $context->clinicDoctors();
        $doctorIds = $doctors->pluck('id')->all();

        $slots = AvailabilitySlot::query()
            ->whereIn('doctor_id', $doctorIds)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $slotsByDay = $slots->groupBy('day_of_week');
        $doctorsById = $doctors->keyBy('id');
        $actingDoctor = $context->resolveDoctorForUser(Auth::user());

        return view('dental.schedule.index', [
            'clinic' => $context->clinic,
            'doctors' => $doctors,
            'doctorsById' => $doctorsById,
            'actingDoctor' => $actingDoctor,
            'slotsByDay' => $slotsByDay,
            'days' => self::DAYS,
        ]);
    }

    public function store(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $doctorIds = $context->clinicDoctorIds();
        abort_if(empty($doctorIds), 403, 'No clinic doctors available.');

        $validated = $request->validate([
            'doctor_id' => ['nullable', 'integer', Rule::in($doctorIds)],
            'day_of_week' => ['required', Rule::in(self::DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration' => ['required', 'integer', 'min:10', 'max:240'],
            'max_bookings_per_slot' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $doctorId = $this->resolveDoctorId($validated['doctor_id'] ?? null, $context);

        $overlapping = AvailabilitySlot::query()
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $validated['day_of_week'])
            ->where('is_active', true)
            ->where('start_time', '<', $validated['end_time'])
            ->where('end_time', '>', $validated['start_time'])
            ->exists();

        if ($overlapping) {
            return back()->withInput()->withErrors([
                'start_time' => __('dental.schedule.overlap'),
            ]);
        }

        AvailabilitySlot::create([
            'doctor_id' => $doctorId,
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'slot_duration' => (int) $validated['slot_duration'],
            'max_bookings_per_slot' => (int) $validated['max_bookings_per_slot'],
            'is_active' => true,
        ]);

        return back()->with('dental_success', __('dental.schedule.saved'));
    }

    public function update(Request $request, AvailabilitySlot $slot, DentalClinicContext $context): RedirectResponse
    {
        $this->ensureClinicSlot($slot, $context);

        $validated = $request->validate([
            'day_of_week' => ['required', Rule::in(self::DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration' => ['required', 'integer', 'min:10', 'max:240'],
            'max_bookings_per_slot' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $overlapping = AvailabilitySlot::query()
            ->where('doctor_id', $slot->doctor_id)
            ->where('id', '!=', $slot->id)
            ->where('day_of_week', $validated['day_of_week'])
            ->where('is_active', true)
            ->where('start_time', '<', $validated['end_time'])
            ->where('end_time', '>', $validated['start_time'])
            ->exists();

        if ($overlapping) {
            return back()->withInput()->withErrors([
                'start_time' => __('dental.schedule.overlap'),
            ]);
        }

        $slot->update([
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'slot_duration' => (int) $validated['slot_duration'],
            'max_bookings_per_slot' => (int) $validated['max_bookings_per_slot'],
        ]);

        return back()->with('dental_success', __('dental.schedule.saved'));
    }

    public function toggle(AvailabilitySlot $slot, DentalClinicContext $context): RedirectResponse
    {
        $this->ensureClinicSlot($slot, $context);

        $slot->update(['is_active' => ! $slot->is_active]);

        return back()->with('dental_success', __('dental.schedule.saved'));
    }

    public function destroy(AvailabilitySlot $slot, DentalClinicContext $context): RedirectResponse
    {
        $this->ensureClinicSlot($slot, $context);

        $slot->delete();

        return back()->with('dental_success', __('dental.schedule.deleted'));
    }

    public function updateAppointmentSettings(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $doctor = $context->resolveDoctorForUser(Auth::user());
        abort_if(! $doctor, 403, 'No clinic doctor profile available.');

        $validated = $request->validate([
            'auto_approve_appointments' => ['nullable', 'boolean'],
        ]);

        $doctor->update([
            'auto_approve_appointments' => $request->boolean('auto_approve_appointments'),
        ]);

        return back()->with('dental_success', __('dental.schedule.settings_saved'));
    }

    private function resolveDoctorId(?int $requestedDoctorId, DentalClinicContext $context): int
    {
        $doctorIds = $context->clinicDoctorIds();

        if ($requestedDoctorId && in_array($requestedDoctorId, $doctorIds, true)) {
            return $requestedDoctorId;
        }

        $doctor = $context->resolveDoctorForUser(Auth::user());
        abort_if(! $doctor, 403, 'No clinic doctor profile available.');

        return $doctor->id;
    }

    private function ensureClinicSlot(AvailabilitySlot $slot, DentalClinicContext $context): void
    {
        abort_unless(in_array((int) $slot->doctor_id, $context->clinicDoctorIds(), true), 403);
    }
}
