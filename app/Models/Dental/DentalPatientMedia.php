<?php

namespace App\Models\Dental;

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
        'uploaded_by',
        'media_type',
        'pair_group_id',
        'title',
        'file_path',
        'taken_at',
        'notes',
    ];

    protected $casts = [
        'taken_at' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return route('dental.patients.media.show', [
            'patient' => $this->patient_id,
            'media' => $this->id,
        ]);
    }
}
