<?php

namespace App\Models\Dental;

use App\Enums\Dental\DentalSterilizationStatus;
use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalSterilizationLog extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const CYCLE_TYPES = ['class_b', 'class_s', 'class_n', 'flash', 'prion'];

    public const INDICATOR_RESULTS = ['pass', 'fail'];

    public const BIO_RESULTS = ['pending', 'pass', 'fail', 'na'];

    public const STATUSES = [
        DentalSterilizationStatus::Passed->value,
        DentalSterilizationStatus::Failed->value,
        DentalSterilizationStatus::Quarantined->value,
    ];

    protected $fillable = [
        'hospital_id',
        'autoclave_name',
        'cycle_number',
        'cycle_type',
        'temperature_c',
        'pressure_bar',
        'duration_minutes',
        'chemical_indicator',
        'biological_indicator',
        'load_contents',
        'status',
        'operator_id',
        'sterilized_at',
        'notes',
    ];

    protected $casts = [
        'temperature_c' => 'decimal:1',
        'pressure_bar' => 'decimal:2',
        'duration_minutes' => 'integer',
        'sterilized_at' => 'datetime',
    ];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
