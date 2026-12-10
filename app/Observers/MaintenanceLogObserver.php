<?php

namespace App\Observers;

use App\Models\LogAktivitas;
use App\Models\MaintenanceLog;
use Illuminate\Support\Facades\Auth;

class MaintenanceLogObserver
{
    public function created(MaintenanceLog $log): void
    {
        $log->loadMissing('unit:id_unit,kode_aset');
        $kodeAset = $log->unit?->kode_aset ?? "Unit #{$log->unit_barang_id}";

        $this->record(
            aksi: 'MAINTENANCE_DICATAT',
            log: $log,
            deskripsi: sprintf(
                'Log perawatan unit %s dicatat (%s, status: %s, biaya: Rp %s).',
                $kodeAset,
                $log->jenis_kerusakan,
                $log->status,
                number_format((float) $log->biaya, 0, ',', '.'),
            ),
        );
    }

    public function updated(MaintenanceLog $log): void
    {
        if (! $log->wasChanged('status')) {
            return;
        }

        $log->loadMissing('unit:id_unit,kode_aset');
        $kodeAset = $log->unit?->kode_aset ?? "Unit #{$log->unit_barang_id}";

        $aksi = match ($log->status) {
            'selesai' => 'MAINTENANCE_SELESAI',
            'dalam_servis' => 'MAINTENANCE_DIMULAI',
            default => 'MAINTENANCE_UPDATE',
        };

        $this->record(
            aksi: $aksi,
            log: $log,
            deskripsi: sprintf(
                'Status perawatan unit %s berubah menjadi %s (biaya final: Rp %s).',
                $kodeAset,
                $log->status,
                number_format((float) $log->biaya, 0, ',', '.'),
            ),
        );
    }

    private function record(string $aksi, MaintenanceLog $log, string $deskripsi): void
    {
        LogAktivitas::query()->create([
            'id_user' => Auth::id(),
            'aksi' => $aksi,
            'tabel_terkait' => 'maintenance_logs',
            'id_referensi' => $log->id,
            'deskripsi' => $deskripsi,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
