<?php

namespace App\Policies;

use App\Models\UnitBarang;
use App\Models\User;

class UnitBarangPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isPetugas();
    }

    public function view(User $user, UnitBarang $unitBarang): bool
    {
        return $user->isAdmin() || $user->isPetugas();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, UnitBarang $unitBarang): bool
    {
        return $user->isAdmin() || $user->isPetugas();
    }

    public function delete(User $user, UnitBarang $unitBarang): bool
    {
        return $user->isAdmin();
    }
}
