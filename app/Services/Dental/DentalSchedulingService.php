<?php

namespace App\Services\Dental;

use App\Models\Appointment;
use App\Models\Dental\DentalChair;
use App\Models\Dental\DentalScheduleBlock;
use App\Models\Doctor;
use App\Models\Hospital;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class DentalSchedulingService
{
    /**
     * Load clinic-wide and doctor-specific schedule blocks for a date.
     */
    public function scheduleBlocksForDate(Doctor $doctor, $date): Collection
    {
        if (! Schema::hasTable('dental_schedule_blocks')) {
            return collect();
        }

        $hospitalId = $doctor->user?->hospital_id;
        if (! $hospitalId) {
            return collect();
        }

        $dateString = Carbon::parse($date)->toDateString();

        return DentalScheduleBlock::query()
            ->where('hospital_id', $hospitalId)
            ->whereDate('block_date', $dateString)
            ->where(function ($query) use ($doctor) {
                $query->whereNull('doctor_id')
                    ->orWhere('doctor_id', $doctor->id);
            })
            ->get();
    }

    public function hasScheduleBlockConflict(Doctor $doctor, Carbon $startTime, Carbon $endTime): bool
    {
        return $this->scheduleBlocksForDate($doctor, $startTime->toDateString())
            ->contains(fn (DentalScheduleBlock $block): bool => $block->overlaps($startTime, $endTime));
    }

    /**
     * Available booking slots for a dental doctor on a given date (respects holidays/time-off).
     */
    public function availableSlots(Doctor $doctor, $date): Collection
    {
        $dayOfWeek = strtolower(Carbon::parse($date)->format('l'));

        $availabilitySlots = $doctor->activeAvailabilitySlots()
            ->where('day_of_week', $dayOfWeek)
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', $date);
            })
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $date);
            })
            ->get();

        $scheduleBlocks = $this->scheduleBlocksForDate($doctor, $date);
        if ($scheduleBlocks->contains(fn (DentalScheduleBlock $block): bool => $block->isFullDay())) {
            return collect();
        }

        $slots = [];
        foreach ($availabilitySlots as $slot) {
            $startTime = Carbon::parse($date.' '.$slot->start_time);
            $endTime = Carbon::parse($date.' '.$slot->end_time);

            while ($startTime->lt($endTime)) {
                $slotEnd = $startTime->copy()->addMinutes($slot->slot_duration);

                if ($slotEnd->lte($endTime)) {
                    $isBlocked = $scheduleBlocks->contains(
                        fn (DentalScheduleBlock $block): bool => $block->overlaps($startTime, $slotEnd)
                    );
                    $hasConflict = $isBlocked || $doctor->hasAppointmentConflict($startTime, $slotEnd);

                    if (! $hasConflict) {
                        $slots[] = [
                            'start_time' => $startTime->format('H:i'),
                            'end_time' => $slotEnd->format('H:i'),
                            'datetime' => $startTime->toDateTimeString(),
                            'available' => true,
                        ];
                    }
                }

                $startTime->addMinutes($slot->slot_duration);
            }
        }

        return collect($slots)->sortBy('start_time')->values();
    }

    /**
     * @return Collection<int, DentalChair>
     */
    public function activeChairs(Hospital $clinic): Collection
    {
        if (! Schema::hasTable('dental_chairs')) {
            return collect();
        }

        return DentalChair::forClinic($clinic)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function hasChairConflict(
        int $chairId,
        Carbon $startTime,
        Carbon $endTime,
        ?int $excludeAppointmentId = null
    ): bool {
        if (! Schema::hasColumn('appointments', 'chair_id')) {
            return false;
        }

        return Appointment::query()
            ->where('chair_id', $chairId)
            ->whereNotIn('status', ['cancelled', 'completed', 'no_show'])
            ->when($excludeAppointmentId !== null, fn ($q) => $q->where('id', '!=', $excludeAppointmentId))
            ->get(['id', 'appointment_date', 'duration', 'appointment_end'])
            ->contains(function (Appointment $appointment) use ($startTime, $endTime): bool {
                $aptStart = $appointment->appointment_date;
                $aptEnd = $appointment->getEndTime() ?: $aptStart->copy()->addMinutes(30);

                return $aptStart->lt($endTime) && $aptEnd->gt($startTime);
            });
    }

    /**
     * @return Collection<int, DentalChair>
     */
    public function availableChairsForSlot(
        Hospital $clinic,
        Carbon $startTime,
        Carbon $endTime,
        ?int $excludeAppointmentId = null
    ): Collection {
        return $this->activeChairs($clinic)
            ->reject(fn (DentalChair $chair): bool => $this->hasChairConflict(
                $chair->id,
                $startTime,
                $endTime,
                $excludeAppointmentId
            ))
            ->values();
    }
}
