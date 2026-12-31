<?php

namespace App\Models\Dental;

use App\Models\Dental\Concerns\BelongsToDentalClinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DentalProcedure extends Model
{
    use BelongsToDentalClinic, HasFactory;

    protected $fillable = [
        'hospital_id',
        'name_ar',
        'name_en',
        'category',
        'cdt_code',
        'default_price',
        'color_code',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'default_price' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function toothRecords(): HasMany
    {
        return $this->hasMany(DentalToothRecord::class, 'procedure_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return $locale === 'ar'
            ? ($this->name_ar ?: $this->name_en)
            : ($this->name_en ?: $this->name_ar);
    }
}
