<?php

namespace App\Observers;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class UserObserver
{
    public function updated(User $user): void
    {
        if ($user->wasChanged('kyc_status')) {
            $status = (string) $user->kyc_status;
            $aksi = match ($status) {
                'menunggu_verifikasi' => 'KYC_DIAJUKAN',
                'terverifikasi' => 'KYC_TERVERIFIKASI',
                'ditolak' => 'KYC_DITOLAK',
                default => 'UPDATE_KYC',
            };

            $catatan = $user->kyc_catatan ? " Catatan: {$user->kyc_catatan}" : '';

            $this->log(
                $aksi,
                $user->id,
                "Status KYC {$user->name} ({$user->email}) berubah menjadi {$status}.{$catatan}",
            );
        }

        if ($user->wasChanged('is_blacklisted')) {
            $aksi = $user->is_blacklisted ? 'BLACKLIST_PENGGUNA' : 'PULIHKAN_BLACKLIST';
            $detail = $user->is_blacklisted
                ? "Akun {$user->name} ({$user->email}) ditangguhkan / masuk blacklist. Alasan: ".($user->blacklist_alasan ?: '-')
                : "Akun {$user->name} ({$user->email}) dipulihkan dari daftar hitam.";

            $this->log($aksi, $user->id, $detail);
        }
    }

    private function log(string $aksi, int $idReferensi, string $deskripsi): void
    {
        LogAktivitas::query()->create([
            'id_user' => Auth::id(),
            'aksi' => $aksi,
            'tabel_terkait' => 'users',
            'id_referensi' => $idReferensi,
            'deskripsi' => $deskripsi,
            'ip_address' => request()?->ip(),
        ]);
    }
}
