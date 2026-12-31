<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalInventoryItem extends Model
{
    use BelongsToDentalClinic, HasFactory;

    public const CATEGORIES = [
        'consumables',
        'anesthetics',
        'restorative',
        'endo',
        'implant',
        'sterilization',
        'ppe',
        'other',
    ];

    public const UNITS = ['box', 'pack', 'piece', 'bottle', 'syringe', 'kit'];

    protected $fillable = [
        'hospital_id',
        'sku',
        'name',
        'category',
        'unit',
        'quantity',
        'reorder_level',
        'unit_cost',
        'supplier',
        'lot_number',
        'expires_at',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'reorder_level' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'expires_at' => 'date',
    ];

    public function isLowStock(): bool
    {
        return (float) $this->quantity <= (float) $this->reorder_level;
    }

    public function isExpiringSoon(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now()->addDays(30)->endOfDay());
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
