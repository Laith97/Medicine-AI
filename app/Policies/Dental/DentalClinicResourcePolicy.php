<?php

namespace App\Policies\Dental;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DentalClinicResourcePolicy
{
    protected function belongsToUserClinic(User $user, Model $resource): bool
    {
        $clinic = $user->resolveDentalClinic();
        if (! $clinic) {
            return false;
        }

        return (int) $resource->getAttribute('hospital_id') === (int) $clinic->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->resolveDentalClinic() !== null;
    }

    public function view(User $user, Model $resource): bool
    {
        return $this->belongsToUserClinic($user, $resource);
    }

    public function create(User $user): bool
    {
        return $user->resolveDentalClinic() !== null;
    }

    public function update(User $user, Model $resource): bool
    {
        return $this->belongsToUserClinic($user, $resource);
    }

    public function delete(User $user, Model $resource): bool
    {
        return $this->belongsToUserClinic($user, $resource);
    }
}
