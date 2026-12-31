<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DentalChart extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'dentition_type',
        'notes',
        'updated_by',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function toothRecords(): HasMany
    {
        return $this->hasMany(DentalToothRecord::class, 'dental_chart_id')
            ->orderByDesc('created_at');
    }

    public function toothFindings(): HasMany
    {
        return $this->hasMany(DentalToothFinding::class, 'dental_chart_id')
            ->orderByDesc('id');
    }
}
