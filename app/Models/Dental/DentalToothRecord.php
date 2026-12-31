<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DentalToothRecord extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const ADULT_TEETH = [
        18, 17, 16, 15, 14, 13, 12, 11,
        21, 22, 23, 24, 25, 26, 27, 28,
        48, 47, 46, 45, 44, 43, 42, 41,
        31, 32, 33, 34, 35, 36, 37, 38,
    ];

    public const DECIDUOUS_TEETH = [
        55, 54, 53, 52, 51,
        61, 62, 63, 64, 65,
        85, 84, 83, 82, 81,
        71, 72, 73, 74, 75,
    ];

    public const SURFACES = ['M', 'O', 'D', 'B', 'L', 'I'];

    public const SHADES = ['A1', 'A2', 'A3', 'A3.5', 'A4', 'B1', 'B2', 'B3', 'C1', 'C2', 'D2', 'BL1', 'BL2'];

    public const PHASES = [1, 2, 3];

    protected $fillable = [
        'hospital_id',
        'dental_chart_id',
        'treatment_plan_id',
        'patient_id',
        'doctor_id',
        'tooth_number',
        'surface',
        'procedure_id',
        'procedure_name_snapshot',
        'status',
        'phase',
        'price',
        'shade',
        'notes',
        'completed_at',
    ];

    protected $casts = [
        'tooth_number' => 'integer',
        'phase' => 'integer',
        'price' => 'decimal:2',
        'completed_at' => 'datetime',
    ];

    public static function isValidFdiTooth(int $toothNumber): bool
    {
        return in_array($toothNumber, self::ADULT_TEETH, true)
            || in_array($toothNumber, self::DECIDUOUS_TEETH, true);
    }

    public static function fdiRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }
            if (! is_numeric($value) || ! self::isValidFdiTooth((int) $value)) {
                $fail('Invalid FDI tooth number.');
            }
        };
    }

    public function chart(): BelongsTo
    {
        return $this->belongsTo(DentalChart::class, 'dental_chart_id');
    }

    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(DentalTreatmentPlan::class, 'treatment_plan_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(DentalProcedure::class, 'procedure_id');
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(DentalLabOrder::class, 'tooth_record_id');
    }
}
