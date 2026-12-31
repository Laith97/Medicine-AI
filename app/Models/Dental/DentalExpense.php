<?php

namespace App\Models\Dental;

use App\Enums\Dental\DentalPaymentMethod;
use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalExpense extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const CATEGORIES = [
        'supplies',
        'lab',
        'rent',
        'salary',
        'utilities',
        'equipment',
        'marketing',
        'other',
    ];

    public const PAYMENT_METHODS = [
        DentalPaymentMethod::Cash->value,
        DentalPaymentMethod::Card->value,
        DentalPaymentMethod::BankTransfer->value,
        DentalPaymentMethod::DigitalWallet->value,
    ];

    protected $fillable = [
        'hospital_id',
        'category',
        'description',
        'vendor',
        'amount',
        'payment_method',
        'expense_date',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
