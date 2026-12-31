<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DentalInstallment extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $fillable = [
        'hospital_id',
        'patient_id',
        'treatment_plan_id',
        'description',
        'installment_number',
        'total_installments',
        'total_amount',
        'tax_amount',
        'paid_amount',
        'due_date',
        'paid_at',
        'voided_at',
        'void_reason',
        'status',
        'payment_method',
        'receipt_number',
        'payment_token',
        'collected_by',
        'notes',
    ];

    protected $casts = [
        'installment_number' => 'integer',
        'total_installments' => 'integer',
        'total_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(DentalTreatmentPlan::class, 'treatment_plan_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DentalInstallmentPayment::class, 'dental_installment_id');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(DentalCreditNote::class, 'dental_installment_id');
    }

    public function getPaymentLinkUrlAttribute(): string
    {
        if (empty($this->payment_token)) {
            $this->forceFill(['payment_token' => \Illuminate\Support\Str::random(48)])->save();
        }

        return route('dental.pay.show', ['token' => $this->payment_token]);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status ?: 'pending';
    }

    public function getRemainingAmountAttribute(): float
    {
        if ($this->status === 'voided') {
            return 0.0;
        }

        return max(0.0, round((float) $this->total_amount - (float) $this->paid_amount, 2));
    }

    /**
     * Shared outstanding-balance definition for analytics, finance and patient screens.
     *
     * Sums the positive per-row remainder across all installments so overpaid rows
     * clamp at zero and stale paid rows with a residual still count consistently.
     */
    public static function outstandingTotal(int|Hospital $clinic, ?int $patientId = null): float
    {
        $clinicId = $clinic instanceof Hospital ? (int) $clinic->id : $clinic;

        $row = static::query()
            ->where('hospital_id', $clinicId)
            ->where('status', '!=', 'voided')
            ->when($patientId !== null, fn ($query) => $query->where('patient_id', $patientId))
            ->selectRaw('COALESCE(SUM(CASE WHEN total_amount > paid_amount THEN total_amount - paid_amount ELSE 0 END), 0) as outstanding_total')
            ->first();

        return round((float) ($row?->outstanding_total ?? 0), 2);
    }

    public function getIsOverdueAttribute(): bool
    {
        return ! in_array($this->status, ['paid', 'voided'], true)
            && $this->due_date !== null
            && $this->due_date->isPast()
            && ! $this->due_date->isToday();
    }

    protected static function booted(): void
    {
        static::creating(function (self $installment): void {
            if (empty($installment->payment_token)) {
                $installment->payment_token = \Illuminate\Support\Str::random(48);
            }
        });
    }
}
