<?php

namespace App\Policies;

use App\Models\Barang;
use App\Models\User;

class BarangPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Barang $barang): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Barang $barang): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Barang $barang): bool
    {
        return $user->isAdmin();
    }
}
