<?php

namespace App\Policies;

use App\Models\Penyewaan;
use App\Models\User;

class PenyewaanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Penyewaan $penyewaan): bool
    {
        if ($user->isAdmin() || $user->isPetugas()) {
            return true;
        }

        return $penyewaan->id_penyewa === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isPenyewa() && $user->is_active;
    }

    public function approve(User $user, Penyewaan $penyewaan): bool
    {
        return ($user->isPetugas() || $user->isAdmin()) && $penyewaan->status === 'menunggu';
    }

    public function reject(User $user, Penyewaan $penyewaan): bool
    {
        return ($user->isPetugas() || $user->isAdmin()) && $penyewaan->status === 'menunggu';
    }

    public function updatePayment(User $user, Penyewaan $penyewaan): bool
    {
        return ($user->isPetugas() || $user->isAdmin()) && $penyewaan->status !== 'ditolak';
    }

    public function processReturn(User $user, Penyewaan $penyewaan): bool
    {
        return ($user->isPetugas() || $user->isAdmin()) && $penyewaan->status === 'disetujui';
    }

    public function uploadBuktiBayar(User $user, Penyewaan $penyewaan): bool
    {
        return $user->isPenyewa()
            && $user->is_active
            && $penyewaan->id_penyewa === $user->id
            && $penyewaan->status !== 'ditolak';
    }

    public function viewBuktiBayar(User $user, Penyewaan $penyewaan): bool
    {
        if ($user->isAdmin() || $user->isPetugas()) {
            return true;
        }

        return $penyewaan->id_penyewa === $user->id;
    }

    public function verifyBuktiBayar(User $user, Penyewaan $penyewaan): bool
    {
        return ($user->isPetugas() || $user->isAdmin()) && $penyewaan->status !== 'ditolak';
    }

    public function manageDeposit(User $user, Penyewaan $penyewaan): bool
    {
        return ($user->isPetugas() || $user->isAdmin()) && $penyewaan->status !== 'ditolak';
    }
}
