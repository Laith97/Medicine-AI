<?php

namespace App\Models\Dental;

use App\Models\Appointment;
use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalRecallLog extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const TYPE_APPOINTMENT_24H = 'appointment_24h';

    public const TYPE_APPOINTMENT_2H = 'appointment_2h';

    public const TYPE_FOLLOW_UP = 'follow_up';

    public const TYPE_RECALL_DUE = 'recall_due';

    public const TYPE_MANUAL_RECALL = 'manual_recall';

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'appointment_id',
        'reminder_type',
        'channel',
        'recipient',
        'message',
        'status',
        'sent_by',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
