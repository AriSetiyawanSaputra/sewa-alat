<?php

namespace App\Observers;

use App\Models\LogAktivitas;
use App\Models\Pengembalian;
use Illuminate\Support\Facades\Auth;

class PengembalianObserver
{
    public function created(Pengembalian $pengembalian): void
    {
        $kerusakanNote = (float) $pengembalian->denda_kerusakan > 0
            ? sprintf(', denda kerusakan Rp %s', number_format((float) $pengembalian->denda_kerusakan, 0, ',', '.'))
            : '';

        $this->record(
            aksi: 'PENGEMBALIAN_ALAT',
            pengembalian: $pengembalian,
            deskripsi: sprintf(
                'Pengembalian transaksi #%d dicatat (terlambat %d hari, denda telat Rp %s%s, status denda: %s).',
                $pengembalian->id_penyewaan,
                $pengembalian->hari_terlambat,
                number_format((float) $pengembalian->total_denda, 0, ',', '.'),
                $kerusakanNote,
                $pengembalian->status_denda,
            ),
        );
    }

    public function updated(Pengembalian $pengembalian): void
    {
        if ($pengembalian->wasChanged('status_denda')) {
            $aksi = $pengembalian->status_denda === 'lunas'
                ? 'PELUNASAN_DENDA'
                : 'UPDATE_STATUS_DENDA';

            $this->record(
                aksi: $aksi,
                pengembalian: $pengembalian,
                deskripsi: sprintf(
                    'Status denda pengembalian #%d (Rp %s) diubah menjadi %s.',
                    $pengembalian->id_pengembalian,
                    number_format((float) $pengembalian->total_denda, 0, ',', '.'),
                    $pengembalian->status_denda,
                ),
            );
        }
    }

    private function record(string $aksi, Pengembalian $pengembalian, string $deskripsi): void
    {
        LogAktivitas::query()->create([
            'id_user' => Auth::id(),
            'aksi' => $aksi,
            'tabel_terkait' => 'pengembalian',
            'id_referensi' => $pengembalian->id_pengembalian,
            'deskripsi' => $deskripsi,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
