<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DentalPayerPlan extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $fillable = [
        'hospital_id',
        'name',
        'payer_code',
        'default_coverage_pct',
        'annual_max_limit',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'default_coverage_pct' => 'decimal:2',
        'annual_max_limit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function claims(): HasMany
    {
        return $this->hasMany(DentalInsuranceClaim::class, 'payer_plan_id');
    }
}
