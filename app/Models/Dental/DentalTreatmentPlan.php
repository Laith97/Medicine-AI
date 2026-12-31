<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DentalTreatmentPlan extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'title',
        'option_group_id',
        'option_label',
        'status',
        'is_accepted',
        'accepted_at',
        'total_amount',
        'discount_amount',
        'tax_amount',
        'net_amount',
        'notes',
    ];

    protected $casts = [
        'is_accepted' => 'boolean',
        'accepted_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function toothRecords(): HasMany
    {
        return $this->hasMany(DentalToothRecord::class, 'treatment_plan_id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(DentalInstallment::class, 'treatment_plan_id')
            ->orderBy('installment_number');
    }
}
