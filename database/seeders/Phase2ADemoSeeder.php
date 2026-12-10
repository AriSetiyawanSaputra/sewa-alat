<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\PaketBundling;
use App\Models\PaketBundlingItem;
use App\Models\Penyewaan;
use App\Models\PenyewaanItem;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\UnitBarangService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class Phase2ADemoSeeder extends Seeder
{
    public function run(): void
    {
        $petugas = User::query()->where('email', 'petugas@sewaalat.test')->first();
        $penyewa = User::query()->where('email', 'penyewa@sewaalat.test')->first();

        if ($petugas === null || $penyewa === null) {
            return;
        }

        // Extra demo customer so penyewa@sewaalat.test still has quota room for portfolio testing (1/3 active)
        $penyewaKedua = User::query()->updateOrCreate(
            ['email' => 'dimas.kreatif@sewaalat.test'],
            [
                'name' => 'Dimas Kreatif Studio',
                'nik_identitas' => '3174011002930005',
                'password' => 'password',
                'role' => 'penyewa',
                'no_hp' => '081277778888',
                'alamat' => 'Jl. Cipete Raya No. 18, Jakarta Selatan',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $kamera = Barang::query()->where('nama_barang', 'like', '%Sony Alpha A7 IV%')->first();
        $lensa = Barang::query()->where('nama_barang', 'like', '%24-70mm%')->first();
        $baterai = Barang::query()->where('nama_barang', 'like', '%NP-FZ100%')->first();
        $speaker = Barang::query()->where('nama_barang', 'like', '%Yamaha DBR12%')->first();
        $kabel = Barang::query()->where('nama_barang', 'like', '%XLR%')->first();

        // 1. Seed 2 Active Paket Bundling
        if ($kamera !== null && $lensa !== null) {
            $paketVideo = PaketBundling::query()->updateOrCreate(
                ['slug' => 'paket-liputan-video-pro'],
                [
                    'nama_paket' => 'Paket Liputan Video Pro',
                    'deskripsi' => 'Bundling hemat untuk produksi video & fotografi profesional: Body Sony A7 IV + Lensa GM II + 2 Baterai cadangan.',
                    'harga_paket_per_hari' => 450000.00,
                    'is_active' => true,
                ],
            );

            PaketBundlingItem::query()->updateOrCreate(
                ['paket_bundling_id' => $paketVideo->id_paket, 'barang_id' => $kamera->id_barang],
                ['jumlah' => 1],
            );
            PaketBundlingItem::query()->updateOrCreate(
                ['paket_bundling_id' => $paketVideo->id_paket, 'barang_id' => $lensa->id_barang],
                ['jumlah' => 1],
            );
            if ($baterai !== null) {
                PaketBundlingItem::query()->updateOrCreate(
                    ['paket_bundling_id' => $paketVideo->id_paket, 'barang_id' => $baterai->id_barang],
                    ['jumlah' => 2],
                );
            }
        }

        if ($speaker !== null && $kabel !== null) {
            $paketAudio = PaketBundling::query()->updateOrCreate(
                ['slug' => 'paket-event-sound-system'],
                [
                    'nama_paket' => 'Paket Event Sound System',
                    'deskripsi' => 'Set lengkap audio seminar & mini concert: 2 Speaker Aktif Yamaha DBR12 + 2 Kabel XLR Neutrik 10m.',
                    'harga_paket_per_hari' => 380000.00,
                    'is_active' => true,
                ],
            );

            PaketBundlingItem::query()->updateOrCreate(
                ['paket_bundling_id' => $paketAudio->id_paket, 'barang_id' => $speaker->id_barang],
                ['jumlah' => 2],
            );
            PaketBundlingItem::query()->updateOrCreate(
                ['paket_bundling_id' => $paketAudio->id_paket, 'barang_id' => $kabel->id_barang],
                ['jumlah' => 2],
            );
        }

        // 2. Demo Multi-Item Transaction with Private Transfer Proof awaiting Petugas verification
        if ($kamera !== null && $lensa !== null) {
            $demoProofPath = 'bukti_bayar/seed-bukti-transfer-demo.png';
            if (! Storage::disk('local')->exists($demoProofPath)) {
                // Minimal valid 1x1 PNG binary so response()->file() renders cleanly in browser/tests
                $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
                if ($pngBinary !== false) {
                    Storage::disk('local')->put($demoProofPath, $pngBinary);
                }
            }

            $tglMulai1 = now()->addDays(2)->toDateString();
            $tglSelesai1 = now()->addDays(4)->toDateString();

            $multiRental = Penyewaan::query()->updateOrCreate(
                ['kode_transaksi' => 'SWA-DEMO-MULTI-001'],
                [
                    'id_penyewa' => $penyewa->id,
                    'id_petugas' => null,
                    'id_barang' => $kamera->id_barang,
                    'jumlah_sewa' => 2,
                    'tgl_sewa' => $tglMulai1,
                    'tgl_kembali_rencana' => $tglSelesai1,
                    'durasi_hari' => 2,
                    'total_biaya_sewa' => round(2 * ((float) $kamera->tarif_sewa_harian + (float) $lensa->tarif_sewa_harian), 2),
                    'status_pembayaran' => 'belum_bayar',
                    'metode_pembayaran' => 'transfer',
                    'bukti_bayar_path' => $demoProofPath,
                    'status_verifikasi_bayar' => 'menunggu',
                    'catatan_verifikasi_bayar' => null,
                    'jenis_jaminan' => 'tanpa_jaminan',
                    'nominal_deposit' => 0.00,
                    'status_deposit' => 'tidak_ada',
                    'denda_kerusakan' => 0.00,
                    'status' => 'menunggu',
                    'keperluan' => 'Dokumentasi pre-wedding & company profile (transaksi multi-alat).',
                    'catatan_penolakan' => null,
                ],
            );

            if ($multiRental->items()->count() === 0) {
                PenyewaanItem::query()->create([
                    'penyewaan_id' => $multiRental->id_penyewaan,
                    'barang_id' => $kamera->id_barang,
                    'jumlah' => 1,
                    'tarif_harian_snapshot' => $kamera->tarif_sewa_harian,
                    'subtotal' => round(2 * (float) $kamera->tarif_sewa_harian, 2),
                ]);
                PenyewaanItem::query()->create([
                    'penyewaan_id' => $multiRental->id_penyewaan,
                    'barang_id' => $lensa->id_barang,
                    'jumlah' => 1,
                    'tarif_harian_snapshot' => $lensa->tarif_sewa_harian,
                    'subtotal' => round(2 * (float) $lensa->tarif_sewa_harian, 2),
                ]);
            }
        }

        // 3. Active Approved Transaction with Deposit Uang (for Dimas Kreatif Studio)
        if ($speaker !== null) {
            $speakerUnit = UnitBarang::query()
                ->where('id_barang', $speaker->id_barang)
                ->where('status_unit', 'tersedia')
                ->orderBy('kode_aset')
                ->first();

            $activeRental = Penyewaan::query()->updateOrCreate(
                ['kode_transaksi' => 'SWA-DEMO-DEPOSIT-002'],
                [
                    'id_penyewa' => $penyewaKedua->id,
                    'id_petugas' => $petugas->id,
                    'id_barang' => $speaker->id_barang,
                    'jumlah_sewa' => 1,
                    'tgl_sewa' => now()->toDateString(),
                    'tgl_kembali_rencana' => now()->addDays(2)->toDateString(),
                    'durasi_hari' => 2,
                    'total_biaya_sewa' => round(2 * (float) $speaker->tarif_sewa_harian, 2),
                    'status_pembayaran' => 'lunas',
                    'metode_pembayaran' => 'qris',
                    'bukti_bayar_path' => null,
                    'status_verifikasi_bayar' => 'terverifikasi',
                    'catatan_verifikasi_bayar' => 'Pembayaran QRIS terkonfirmasi masuk.',
                    'jenis_jaminan' => 'deposit_uang',
                    'nominal_deposit' => 500000.00,
                    'status_deposit' => 'ditahan',
                    'denda_kerusakan' => 0.00,
                    'status' => 'disetujui',
                    'keperluan' => 'Seminar teknologi kampus dengan deposit keamanan Rp 500.000.',
                    'catatan_penolakan' => null,
                ],
            );

            if ($activeRental->items()->count() === 0) {
                PenyewaanItem::query()->create([
                    'penyewaan_id' => $activeRental->id_penyewaan,
                    'barang_id' => $speaker->id_barang,
                    'jumlah' => 1,
                    'tarif_harian_snapshot' => $speaker->tarif_sewa_harian,
                    'subtotal' => round(2 * (float) $speaker->tarif_sewa_harian, 2),
                ]);
            }

            if ($speakerUnit !== null && $activeRental->units()->count() === 0) {
                PenyewaanUnit::query()->create([
                    'id_penyewaan' => $activeRental->id_penyewaan,
                    'id_unit' => $speakerUnit->id_unit,
                    'kondisi_keluar' => 'baik',
                ]);
                $speakerUnit->update(['status_unit' => 'dipinjam']);
                app(UnitBarangService::class)->syncBarangStock($speaker);
            }
        }

        // 4. Future Scheduled Booking (for anti-overlap calendar demo)
        if ($kamera !== null) {
            $futureStart = now()->addDays(7)->toDateString();
            $futureEnd = now()->addDays(9)->toDateString();

            $futureBooking = Penyewaan::query()->updateOrCreate(
                ['kode_transaksi' => 'SWA-DEMO-JADWAL-003'],
                [
                    'id_penyewa' => $penyewaKedua->id,
                    'id_petugas' => null,
                    'id_barang' => $kamera->id_barang,
                    'jumlah_sewa' => 1,
                    'tgl_sewa' => $futureStart,
                    'tgl_kembali_rencana' => $futureEnd,
                    'durasi_hari' => 2,
                    'total_biaya_sewa' => round(2 * (float) $kamera->tarif_sewa_harian, 2),
                    'status_pembayaran' => 'belum_bayar',
                    'metode_pembayaran' => 'tunai',
                    'status_verifikasi_bayar' => 'belum_upload',
                    'jenis_jaminan' => 'ktp_sim',
                    'nominal_deposit' => 0.00,
                    'status_deposit' => 'tidak_ada',
                    'denda_kerusakan' => 0.00,
                    'status' => 'menunggu',
                    'keperluan' => 'Jadwal booking mendatang untuk demonstrasi anti-bentrok tanggal.',
                ],
            );

            if ($futureBooking->items()->count() === 0) {
                PenyewaanItem::query()->create([
                    'penyewaan_id' => $futureBooking->id_penyewaan,
                    'barang_id' => $kamera->id_barang,
                    'jumlah' => 1,
                    'tarif_harian_snapshot' => $kamera->tarif_sewa_harian,
                    'subtotal' => round(2 * (float) $kamera->tarif_sewa_harian, 2),
                ]);
            }
        }
    }
}
