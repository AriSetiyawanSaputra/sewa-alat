<?php

namespace App\Observers;

use App\Models\LogAktivitas;
use App\Models\Penyewaan;
use Illuminate\Support\Facades\Auth;

class PenyewaanObserver
{
    public function created(Penyewaan $penyewaan): void
    {
        $this->record(
            aksi: 'PENGAJUAN_SEWA',
            penyewaan: $penyewaan,
            deskripsi: sprintf(
                'Pengajuan sewa %s dibuat (%d unit, durasi %d hari, total Rp %s).',
                $penyewaan->kode_transaksi,
                $penyewaan->jumlah_sewa,
                $penyewaan->durasi_hari,
                number_format((float) $penyewaan->total_biaya_sewa, 0, ',', '.'),
            ),
        );
    }

    public function updated(Penyewaan $penyewaan): void
    {
        if ($penyewaan->wasChanged('status')) {
            $oldStatus = (string) $penyewaan->getOriginal('status');
            $newStatus = $penyewaan->status;
            $suffix = $newStatus === 'ditolak' && $penyewaan->catatan_penolakan !== null
                ? " Alasan: {$penyewaan->catatan_penolakan}"
                : '';

            $this->record(
                aksi: 'STATUS_'.strtoupper($newStatus),
                penyewaan: $penyewaan,
                deskripsi: sprintf(
                    'Status transaksi %s berubah dari %s menjadi %s.%s',
                    $penyewaan->kode_transaksi,
                    $oldStatus,
                    $newStatus,
                    $suffix,
                ),
            );
        }

        if ($penyewaan->wasChanged('status_pembayaran')) {
            $aksi = $penyewaan->status_pembayaran === 'lunas'
                ? 'PEMBAYARAN_LUNAS'
                : 'PEMBAYARAN_BELUM_BAYAR';

            $this->record(
                aksi: $aksi,
                penyewaan: $penyewaan,
                deskripsi: sprintf(
                    'Status pembayaran transaksi %s diubah menjadi %s.',
                    $penyewaan->kode_transaksi,
                    $penyewaan->status_pembayaran,
                ),
            );
        }
    }

    private function record(string $aksi, Penyewaan $penyewaan, string $deskripsi): void
    {
        LogAktivitas::query()->create([
            'id_user' => Auth::id(),
            'aksi' => $aksi,
            'tabel_terkait' => 'penyewaan',
            'id_referensi' => $penyewaan->id_penyewaan,
            'deskripsi' => $deskripsi,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
