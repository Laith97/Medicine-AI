<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalConsentForm extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SIGNED = 'signed';

    public const STATUS_REVOKED = 'revoked';

    public const RELATIONSHIPS = ['self', 'parent_guardian', 'representative'];

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'treatment_plan_id',
        'template_key',
        'title',
        'body',
        'locale',
        'status',
        'signer_name',
        'signer_relationship',
        'signature_data',
        'signed_at',
        'signed_ip',
        'created_by',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
