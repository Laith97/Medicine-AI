<?php

namespace App\Models\Dental\Concerns;

use App\Models\Hospital;
use App\Support\DentalClinicContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToDentalClinic
{
    public static function bootBelongsToDentalClinic(): void
    {
        static::creating(function ($model) {
            if (empty($model->hospital_id) && app()->bound(DentalClinicContext::class)) {
                $model->hospital_id = app(DentalClinicContext::class)->clinicId();
            }
        });
    }

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class);
    }

    public function scopeForClinic(Builder $query, int|Hospital $clinic): Builder
    {
        $clinicId = $clinic instanceof Hospital ? $clinic->id : $clinic;

        return $query->where($this->getTable().'.hospital_id', $clinicId);
    }
}
