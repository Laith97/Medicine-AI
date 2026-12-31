<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalToothFinding extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $table = 'dental_tooth_findings';

    public const FINDING_TYPES = ['decay', 'missing', 'old_work'];

    protected $fillable = [
        'hospital_id',
        'dental_chart_id',
        'patient_id',
        'recorded_by',
        'tooth_number',
        'finding_type',
        'surface',
        'notes',
    ];

    protected $casts = [
        'tooth_number' => 'integer',
    ];

    public function chart(): BelongsTo
    {
        return $this->belongsTo(DentalChart::class, 'dental_chart_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
