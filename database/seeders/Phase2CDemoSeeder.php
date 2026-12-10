<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\MaintenanceLog;
use App\Models\Penyewaan;
use App\Models\PenyewaanItem;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\UnitBarangService;
use Illuminate\Database\Seeder;

class Phase2CDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@sewaalat.test')->first();
        $petugas = User::query()->where('email', 'petugas@sewaalat.test')->first();
        $penyewaKedua = User::query()->where('email', 'dimas.kreatif@sewaalat.test')->first()
            ?? User::query()->where('email', 'penyewa@sewaalat.test')->first();

        if ($admin === null || $petugas === null || $penyewaKedua === null) {
            return;
        }

        $unitBarangService = app(UnitBarangService::class);

        // 1. Seed 1 active maintenance log (`dalam_servis`) -> sets unit status to `perawatan`
        $lensa = Barang::query()->where('nama_barang', 'like', '%24-70mm%')->first();
        if ($lensa !== null) {
            $lensaUnit = UnitBarang::query()
                ->where('id_barang', $lensa->id_barang)
                ->whereIn('status_unit', ['tersedia', 'rusak', 'perawatan'])
                ->orderByDesc('kode_aset')
                ->first();

            if ($lensaUnit !== null) {
                MaintenanceLog::query()->firstOrCreate(
                    [
                        'unit_barang_id' => $lensaUnit->id_unit,
                        'status' => 'dalam_servis',
                    ],
                    [
                        'tanggal_masuk' => now()->subDays(2)->toDateString(),
                        'tanggal_selesai' => null,
                        'jenis_kerusakan' => 'Kalibrasi ring fokus & pembersihan jamur optik',
                        'vendor' => 'Optik Pro Camera Service',
                        'biaya' => 350000.00,
                        'catatan' => 'Estimasi pengerjaan 3 hari kerja.',
                        'created_by' => $admin->id,
                    ],
                );

                $lensaUnit->updateQuietly(['status_unit' => 'perawatan']);
                $unitBarangService->syncBarangStock($lensa);
            }
        }

        // 2. Seed 2 completed maintenance logs (`selesai`) for live Unit ROI Analytics
        $kamera = Barang::query()->where('nama_barang', 'like', '%Sony Alpha A7 IV%')->first();
        if ($kamera !== null) {
            $camUnit = UnitBarang::query()
                ->where('id_barang', $kamera->id_barang)
                ->orderBy('kode_aset')
                ->first();

            if ($camUnit !== null) {
                MaintenanceLog::query()->firstOrCreate(
                    [
                        'unit_barang_id' => $camUnit->id_unit,
                        'jenis_kerusakan' => 'Sensor cleaning berkala & update firmware body',
                    ],
                    [
                        'tanggal_masuk' => now()->subDays(25)->toDateString(),
                        'tanggal_selesai' => now()->subDays(23)->toDateString(),
                        'vendor' => 'Sony Authorized Care Jakarta',
                        'biaya' => 225000.00,
                        'status' => 'selesai',
                        'catatan' => 'Sensor bersih 100%, shutter count normal.',
                        'created_by' => $admin->id,
                    ],
                );
            }
        }

        $speaker = Barang::query()->where('nama_barang', 'like', '%Yamaha DBR12%')->first();
        if ($speaker !== null) {
            $speakerUnit = UnitBarang::query()
                ->where('id_barang', $speaker->id_barang)
                ->orderBy('kode_aset')
                ->first();

            if ($speakerUnit !== null) {
                MaintenanceLog::query()->firstOrCreate(
                    [
                        'unit_barang_id' => $speakerUnit->id_unit,
                        'jenis_kerusakan' => 'Penggantian konektor input XLR & pengecekan amplifier',
                    ],
                    [
                        'tanggal_masuk' => now()->subDays(18)->toDateString(),
                        'tanggal_selesai' => now()->subDays(16)->toDateString(),
                        'vendor' => 'Audio Tech Workshop',
                        'biaya' => 175000.00,
                        'status' => 'selesai',
                        'catatan' => 'Output suara jernih, lulus load test 2 jam.',
                        'created_by' => $admin->id,
                    ],
                );
            }
        }

        // 3. Seed 1 active overdue rental (past tgl_kembali_rencana) for cron & WA reminder showcase
        $bor = Barang::query()->where('nama_barang', 'like', '%Bor%')->first()
            ?? $kamera;

        if ($bor !== null) {
            $borUnit = UnitBarang::query()
                ->where('id_barang', $bor->id_barang)
                ->where('status_unit', 'tersedia')
                ->orderBy('kode_aset')
                ->first();

            $overdueRental = Penyewaan::query()->updateOrCreate(
                ['kode_transaksi' => 'SWA-DEMO-OVERDUE-005'],
                [
                    'id_penyewa' => $penyewaKedua->id,
                    'id_petugas' => $petugas->id,
                    'id_barang' => $bor->id_barang,
                    'jumlah_sewa' => 1,
                    'tgl_sewa' => now()->subDays(5)->toDateString(),
                    'tgl_kembali_rencana' => now()->subDays(2)->toDateString(),
                    'durasi_hari' => 3,
                    'total_biaya_sewa' => round(3 * (float) $bor->tarif_sewa_harian, 2),
                    'status_pembayaran' => 'lunas',
                    'metode_pembayaran' => 'transfer',
                    'status_verifikasi_bayar' => 'terverifikasi',
                    'jenis_jaminan' => 'ktp_sim',
                    'nominal_deposit' => 0.00,
                    'status_deposit' => 'ditahan',
                    'denda_kerusakan' => 0.00,
                    'status' => 'disetujui',
                    'is_overdue' => true,
                    'keperluan' => 'Proyek instalasi booth pameran (demo transaksi melewati tenggat).',
                ],
            );

            if ($overdueRental->items()->count() === 0) {
                PenyewaanItem::query()->create([
                    'penyewaan_id' => $overdueRental->id_penyewaan,
                    'barang_id' => $bor->id_barang,
                    'jumlah' => 1,
                    'tarif_harian_snapshot' => $bor->tarif_sewa_harian,
                    'subtotal' => round(3 * (float) $bor->tarif_sewa_harian, 2),
                ]);
            }

            if ($borUnit !== null && $overdueRental->units()->count() === 0) {
                PenyewaanUnit::query()->create([
                    'id_penyewaan' => $overdueRental->id_penyewaan,
                    'id_unit' => $borUnit->id_unit,
                    'kondisi_keluar' => 'baik',
                ]);
                $borUnit->updateQuietly(['status_unit' => 'dipinjam']);
                $unitBarangService->syncBarangStock($bor);
            }
        }
    }
}
