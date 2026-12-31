<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalSpecialtySheet extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const TYPES = ['endo', 'implant', 'ortho'];

    public const STATUSES = ['active', 'completed', 'archived'];

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'doctor_id',
        'sheet_type',
        'tooth_number',
        'title',
        'status',
        'performed_at',
        'data',
        'notes',
    ];

    protected $casts = [
        'tooth_number' => 'integer',
        'performed_at' => 'date',
        'data' => 'array',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }
}
