<?php

namespace App\Models\Dental;

use App\Models\Appointment;
use App\Models\Dental\Concerns\BelongsToDentalClinic;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DentalChair extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $fillable = [
        'hospital_id',
        'name',
        'code',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'chair_id');
    }
}
