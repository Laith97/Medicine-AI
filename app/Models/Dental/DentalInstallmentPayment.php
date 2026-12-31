<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Enums\Dental\DentalPaymentEntryType;

class DentalInstallmentPayment extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const TYPE_PAYMENT = DentalPaymentEntryType::Payment->value;

    public const TYPE_REFUND = DentalPaymentEntryType::Refund->value;

    protected $fillable = [
        'hospital_id',
        'dental_installment_id',
        'patient_id',
        'amount',
        'entry_type',
        'refunded_payment_id',
        'payment_method',
        'receipt_number',
        'collected_by',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function refundedPayment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'refunded_payment_id');
    }

    public function creditNote(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\Dental\DentalCreditNote::class, 'dental_installment_payment_id');
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(DentalInstallment::class, 'dental_installment_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }
}
