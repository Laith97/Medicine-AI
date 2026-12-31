<?php

namespace App\Models\Dental;

use App\Enums\Dental\DentalInsuranceClaimStatus;
use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalInsuranceClaim extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const STATUSES = [
        DentalInsuranceClaimStatus::Draft->value,
        DentalInsuranceClaimStatus::Submitted->value,
        DentalInsuranceClaimStatus::Approved->value,
        DentalInsuranceClaimStatus::PartiallyPaid->value,
        DentalInsuranceClaimStatus::Paid->value,
        DentalInsuranceClaimStatus::Denied->value,
    ];

    public const PRE_AUTH_STATUSES = ['not_required', 'pending', 'approved', 'denied'];

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'treatment_plan_id',
        'claim_number',
        'payer_name',
        'payer_plan_id',
        'policy_number',
        'member_id',
        'pre_auth_number',
        'pre_auth_status',
        'pre_auth_requested_at',
        'pre_auth_approved_at',
        'pre_auth_notes',
        'items',
        'billed_amount',
        'covered_amount',
        'coverage_limit',
        'coinsurance_pct',
        'patient_portion',
        'status',
        'submitted_at',
        'resolved_at',
        'denial_reason',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'items' => 'array',
        'billed_amount' => 'decimal:2',
        'covered_amount' => 'decimal:2',
        'coverage_limit' => 'decimal:2',
        'coinsurance_pct' => 'decimal:2',
        'patient_portion' => 'decimal:2',
        'submitted_at' => 'datetime',
        'resolved_at' => 'datetime',
        'pre_auth_requested_at' => 'datetime',
        'pre_auth_approved_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(DentalTreatmentPlan::class, 'treatment_plan_id');
    }

    public function payerPlan(): BelongsTo
    {
        return $this->belongsTo(DentalPayerPlan::class, 'payer_plan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
