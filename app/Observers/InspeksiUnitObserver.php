<?php

namespace App\Observers;

use App\Models\InspeksiUnit;
use App\Models\LogAktivitas;
use Illuminate\Support\Facades\Auth;

class InspeksiUnitObserver
{
    public function created(InspeksiUnit $inspeksi): void
    {
        $inspeksi->loadMissing('penyewaanUnit.unit:id_unit,kode_aset', 'penyewaanUnit.penyewaan:id_penyewaan,kode_transaksi');

        $kodeAset = $inspeksi->penyewaanUnit?->unit?->kode_aset ?? "Unit #{$inspeksi->penyewaan_unit_id}";
        $kodeTrx = $inspeksi->penyewaanUnit?->penyewaan?->kode_transaksi ?? '-';
        $aksi = $inspeksi->tipe === 'serah_terima'
            ? 'INSPEKSI_SERAH_TERIMA'
            : 'INSPEKSI_PENGEMBALIAN';

        $this->log(
            $aksi,
            $inspeksi->id,
            "Inspeksi {$inspeksi->tipe} unit {$kodeAset} pada transaksi {$kodeTrx} (kondisi: {$inspeksi->kondisi}).",
        );
    }

    private function log(string $aksi, int $idReferensi, string $deskripsi): void
    {
        LogAktivitas::query()->create([
            'id_user' => Auth::id(),
            'aksi' => $aksi,
            'tabel_terkait' => 'inspeksi_unit',
            'id_referensi' => $idReferensi,
            'deskripsi' => $deskripsi,
            'ip_address' => request()?->ip(),
        ]);
    }
}
