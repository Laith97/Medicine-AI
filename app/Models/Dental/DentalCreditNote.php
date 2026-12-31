<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalCreditNote extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'dental_installment_id',
        'dental_installment_payment_id',
        'credit_note_number',
        'amount',
        'reason',
        'issued_by',
        'issued_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'issued_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(DentalInstallment::class, 'dental_installment_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(DentalInstallmentPayment::class, 'dental_installment_payment_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
