<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->id !== $model->id;
    }

    public function viewKyc(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->isPetugas() || $user->id === $model->id;
    }

    public function reviewKyc(User $user, User $model): bool
    {
        return ($user->isAdmin() || $user->isPetugas()) && $user->id !== $model->id;
    }

    public function manageBlacklist(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->id !== $model->id && ! $model->isAdmin();
    }
}
