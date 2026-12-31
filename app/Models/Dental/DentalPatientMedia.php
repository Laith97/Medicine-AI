<?php

namespace App\Models\Dental;

use App\Models\Appointment;
use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalPatientMedia extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $table = 'dental_patient_media';

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'appointment_id',
        'uploaded_by',
        'media_type',
        'tooth_number',
        'pair_group_id',
        'title',
        'file_path',
        'taken_at',
        'notes',
        'annotations',
        'calibration_mm_per_px',
        'dicom_metadata',
    ];

    protected $casts = [
        'tooth_number' => 'integer',
        'taken_at' => 'date',
        'annotations' => 'array',
        'calibration_mm_per_px' => 'decimal:4',
        'dicom_metadata' => 'array',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function getUrlAttribute(): string
    {
        return route('dental.patients.media.show', [
            'patient' => $this->patient_id,
            'media' => $this->id,
        ]);
    }
}
