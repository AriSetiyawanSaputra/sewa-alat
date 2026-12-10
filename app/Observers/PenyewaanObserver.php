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

        if ($penyewaan->wasChanged('bukti_bayar_path') && $penyewaan->bukti_bayar_path !== null) {
            $this->record(
                aksi: 'UNGGAH_BUKTI_BAYAR',
                penyewaan: $penyewaan,
                deskripsi: sprintf(
                    'Bukti pembayaran (%s) diunggah untuk transaksi %s.',
                    strtoupper($penyewaan->metode_pembayaran),
                    $penyewaan->kode_transaksi,
                ),
            );
        }

        if (
            $penyewaan->wasChanged('status_verifikasi_bayar')
            && in_array($penyewaan->status_verifikasi_bayar, ['terverifikasi', 'ditolak'], true)
        ) {
            $suffix = $penyewaan->catatan_verifikasi_bayar !== null && $penyewaan->catatan_verifikasi_bayar !== ''
                ? " Catatan: {$penyewaan->catatan_verifikasi_bayar}"
                : '';

            $this->record(
                aksi: 'VERIFIKASI_BAYAR_'.strtoupper($penyewaan->status_verifikasi_bayar),
                penyewaan: $penyewaan,
                deskripsi: sprintf(
                    'Verifikasi bukti bayar transaksi %s berstatus %s.%s',
                    $penyewaan->kode_transaksi,
                    $penyewaan->status_verifikasi_bayar,
                    $suffix,
                ),
            );
        }

        if ($penyewaan->wasChanged(['jenis_jaminan', 'nominal_deposit', 'status_deposit'])) {
            $this->record(
                aksi: 'UPDATE_DEPOSIT',
                penyewaan: $penyewaan,
                deskripsi: sprintf(
                    'Data jaminan/deposit transaksi %s diperbarui (%s, Rp %s, status: %s).',
                    $penyewaan->kode_transaksi,
                    $penyewaan->jenis_jaminan,
                    number_format((float) $penyewaan->nominal_deposit, 0, ',', '.'),
                    $penyewaan->status_deposit,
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
