<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\AvailabilitySlot;
use App\Models\Dental\DentalChair;
use App\Models\Dental\DentalScheduleBlock;
use App\Services\Dental\DentalSchedulingService;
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
        $blocks = DentalScheduleBlock::forClinic($context->clinic)
            ->with('doctor.user')
            ->whereDate('block_date', '>=', today()->subDays(7))
            ->orderBy('block_date')
            ->orderBy('start_time')
            ->get();

        $chairs = DentalChair::forClinic($context->clinic)
            ->orderBy('name')
            ->get();

        return view('dental.schedule.index', [
            'clinic' => $context->clinic,
            'doctors' => $doctors,
            'doctorsById' => $doctorsById,
            'actingDoctor' => $actingDoctor,
            'slotsByDay' => $slotsByDay,
            'days' => self::DAYS,
            'blocks' => $blocks,
            'chairs' => $chairs,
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

    public function storeBlock(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $doctorIds = $context->clinicDoctorIds();

        $validated = $request->validate([
            'doctor_id' => ['nullable', 'integer', Rule::in($doctorIds)],
            'block_date' => ['required', 'date'],
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_with:start_time', 'date_format:H:i', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        DentalScheduleBlock::create([
            'hospital_id' => $context->clinicId(),
            'doctor_id' => ! empty($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            'block_date' => $validated['block_date'],
            'start_time' => ! empty($validated['start_time']) ? $validated['start_time'] : null,
            'end_time' => ! empty($validated['end_time']) ? $validated['end_time'] : null,
            'reason' => ! empty($validated['reason']) ? trim($validated['reason']) : null,
            'created_by' => Auth::id(),
        ]);

        return back()->with('dental_success', __('dental.schedule.block_saved'));
    }

    public function destroyBlock(DentalScheduleBlock $block, DentalClinicContext $context): RedirectResponse
    {
        $this->authorize('delete', $block);
        $block->delete();

        return back()->with('dental_success', __('dental.schedule.block_deleted'));
    }

    public function updateAppointmentSettings(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $doctor = $context->resolveDoctorForUser(Auth::user());
        abort_if(! $doctor, 403, 'No clinic doctor profile available.');

        $validated = $request->validate([
            'auto_approve_appointments' => ['nullable', 'boolean'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $updates = [
            'auto_approve_appointments' => $request->boolean('auto_approve_appointments'),
        ];

        if (array_key_exists('commission_rate', $validated) && $validated['commission_rate'] !== null) {
            $updates['dental_commission_rate'] = round((float) $validated['commission_rate'], 2);
        }

        $doctor->update($updates);

        return back()->with('dental_success', __('dental.schedule.settings_saved'));
    }

    public function storeChair(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $name = trim($validated['name']);
        $exists = DentalChair::forClinic($context->clinic)->where('name', $name)->exists();
        if ($exists) {
            return back()->withInput()->withErrors(['name' => __('dental.schedule.chair_duplicate')]);
        }

        DentalChair::create([
            'hospital_id' => $context->clinicId(),
            'name' => $name,
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
            'is_active' => true,
        ]);

        return back()->with('dental_success', __('dental.schedule.chair_saved'));
    }

    public function toggleChair(DentalChair $chair): RedirectResponse
    {
        $this->authorize('update', $chair);
        $chair->update(['is_active' => ! $chair->is_active]);

        return back()->with('dental_success', __('dental.schedule.chair_saved'));
    }

    public function destroyChair(DentalChair $chair): RedirectResponse
    {
        $this->authorize('delete', $chair);

        if ($chair->appointments()->exists()) {
            $chair->update(['is_active' => false]);

            return back()->with('dental_success', __('dental.schedule.chair_deactivated_instead'));
        }

        $chair->delete();

        return back()->with('dental_success', __('dental.schedule.chair_deleted'));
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
