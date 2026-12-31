<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalMedicalHistory extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const CONDITIONS = [
        'penicillin_allergy' => 'high',
        'latex_allergy' => 'high',
        'local_anesthesia_reaction' => 'high',
        'bleeding_disorder' => 'high',
        'anticoagulants' => 'high',
        'pregnancy' => 'high',
        'bisphosphonates' => 'high',
        'heart_disease' => 'high',
        'prosthetic_joint_pacemaker' => 'high',
        'diabetes' => 'moderate',
        'hypertension' => 'moderate',
        'asthma' => 'moderate',
        'hepatitis_hiv' => 'moderate',
        'kidney_liver_disease' => 'moderate',
        'smoker' => 'moderate',
    ];

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'conditions',
        'current_medications',
        'allergies_text',
        'emergency_contact_name',
        'emergency_contact_phone',
        'physician_name',
        'notes',
        'intake_token',
        'intake_token_expires_at',
        'intake_submitted_at',
        'intake_submitted_ip',
        'reviewed_at',
        'reviewed_by',
    ];

    protected $casts = [
        'conditions' => 'array',
        'reviewed_at' => 'datetime',
        'intake_token_expires_at' => 'datetime',
        'intake_submitted_at' => 'datetime',
    ];

    public function hasValidIntakeToken(): bool
    {
        return $this->intake_token !== null
            && $this->intake_token_expires_at !== null
            && $this->intake_token_expires_at->isFuture();
    }

    /**
     * @return array<int, string>
     */
    public function activeFlags(): array
    {
        $raw = is_array($this->conditions) ? $this->conditions : [];
        $valid = [];

        foreach ($raw as $key => $value) {
            if (is_int($key) && is_string($value) && array_key_exists($value, self::CONDITIONS)) {
                $valid[] = $value;
            } elseif (is_string($key) && $value && array_key_exists($key, self::CONDITIONS)) {
                $valid[] = $key;
            }
        }

        return array_values(array_unique($valid));
    }

    /**
     * @return array<int, string>
     */
    public function highRiskFlags(): array
    {
        return array_values(array_filter(
            $this->activeFlags(),
            fn (string $key): bool => (self::CONDITIONS[$key] ?? 'moderate') === 'high'
        ));
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
