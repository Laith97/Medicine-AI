<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalScheduleBlock extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $table = 'dental_schedule_blocks';

    protected $fillable = [
        'hospital_id',
        'doctor_id',
        'block_date',
        'start_time',
        'end_time',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'block_date' => 'date',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isFullDay(): bool
    {
        return $this->start_time === null && $this->end_time === null;
    }

    public function overlaps(Carbon $start, Carbon $end): bool
    {
        $blockDate = $this->block_date?->toDateString();
        if (! $blockDate) {
            return false;
        }

        if ($blockDate !== $start->toDateString() && $blockDate !== $end->toDateString()) {
            return false;
        }

        if ($this->isFullDay()) {
            return true;
        }

        if (! $this->start_time || ! $this->end_time) {
            return false;
        }

        $blockStart = Carbon::parse($blockDate.' '.$this->start_time);
        $blockEnd = Carbon::parse($blockDate.' '.$this->end_time);

        return $blockStart->lt($end) && $blockEnd->gt($start);
    }
}
