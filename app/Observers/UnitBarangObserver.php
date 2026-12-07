<?php

namespace App\Observers;

use App\Models\LogAktivitas;
use App\Models\UnitBarang;
use Illuminate\Support\Facades\Auth;

class UnitBarangObserver
{
    public function created(UnitBarang $unitBarang): void
    {
        $this->record(
            aksi: 'REGISTRASI_UNIT',
            unitBarang: $unitBarang,
            deskripsi: sprintf(
                'Unit fisik %s didaftarkan di %s (rak: %s, status: %s, kondisi: %s).',
                $unitBarang->kode_aset,
                $unitBarang->lokasi_gudang,
                $unitBarang->kode_rak ?? '-',
                $unitBarang->status_unit,
                $unitBarang->kondisi_fisik,
            ),
        );
    }

    public function updated(UnitBarang $unitBarang): void
    {
        $trackedFields = ['status_unit', 'kondisi_fisik', 'lokasi_gudang', 'kode_rak'];
        $changes = [];

        foreach ($trackedFields as $field) {
            if ($unitBarang->wasChanged($field)) {
                $old = $unitBarang->getOriginal($field) ?? '-';
                $new = $unitBarang->getAttribute($field) ?? '-';
                $changes[] = "{$field}: {$old} -> {$new}";
            }
        }

        if ($changes !== []) {
            $this->record(
                aksi: 'UPDATE_UNIT',
                unitBarang: $unitBarang,
                deskripsi: sprintf(
                    'Unit %s diperbarui (%s).',
                    $unitBarang->kode_aset,
                    implode(', ', $changes),
                ),
            );
        }
    }

    public function deleted(UnitBarang $unitBarang): void
    {
        $this->record(
            aksi: 'HAPUS_UNIT',
            unitBarang: $unitBarang,
            deskripsi: sprintf(
                'Unit fisik %s diarsipkan (soft delete).',
                $unitBarang->kode_aset,
            ),
        );
    }

    private function record(string $aksi, UnitBarang $unitBarang, string $deskripsi): void
    {
        LogAktivitas::query()->create([
            'id_user' => Auth::id(),
            'aksi' => $aksi,
            'tabel_terkait' => 'unit_barang',
            'id_referensi' => $unitBarang->id_unit,
            'deskripsi' => $deskripsi,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
