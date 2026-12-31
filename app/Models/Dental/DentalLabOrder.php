<?php

namespace App\Models\Dental;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DentalLabOrder extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const STATUSES = ['sent', 'received', 'in_progress', 'ready'];

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'tooth_record_id',
        'tooth_number',
        'material',
        'shade',
        'lab_name',
        'lab_whatsapp',
        'due_date',
        'status',
        'lab_cost',
        'lab_paid',
        'lab_paid_at',
        'public_token',
        'notes',
        'status_updated_at',
    ];

    protected $casts = [
        'tooth_number' => 'integer',
        'due_date' => 'date',
        'lab_cost' => 'decimal:2',
        'lab_paid' => 'boolean',
        'lab_paid_at' => 'datetime',
        'status_updated_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DentalLabOrder $order) {
            if (empty($order->public_token)) {
                $order->public_token = (string) Str::uuid();
            }
            if (empty($order->status)) {
                $order->status = DentalLabOrderStatus::Sent->value;
            }
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function toothRecord(): BelongsTo
    {
        return $this->belongsTo(DentalToothRecord::class, 'tooth_record_id');
    }

    public function getPatientDisplayNameAttribute(): string
    {
        $name = trim((string) ($this->patient?->name ?? 'Patient'));
        $parts = preg_split('/\s+/', $name) ?: [];
        if (count($parts) <= 1) {
            return $name;
        }

        $first = $parts[0];
        $lastInitial = mb_substr($parts[count($parts) - 1], 0, 1);

        return "{$first} {$lastInitial}.";
    }

    public function getTrackingUrlAttribute(): string
    {
        return route('dental.lab-track.show', ['public_token' => $this->public_token]);
    }
}
