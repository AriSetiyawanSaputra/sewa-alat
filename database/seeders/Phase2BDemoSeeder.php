<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\InspeksiUnit;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\PenyewaanItem;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use App\Notifications\SewaNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class Phase2BDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@sewaalat.test')->first();
        $petugas = User::query()->where('email', 'petugas@sewaalat.test')->first();
        $penyewa = User::query()->where('email', 'penyewa@sewaalat.test')->first();

        if ($admin === null || $petugas === null || $penyewa === null) {
            return;
        }

        // Valid minimal 1x1 PNG placeholder binary for demo files
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // 1. Seed standard checklist (kelengkapan_standar) on sample Barang items
        $checklistDefaults = [
            'Sony Alpha A7 IV' => ['Bodi Kamera', 'Tutup Body', 'Baterai NP-FZ100', 'Charger USB-C', 'Strap', 'Tas Kamera'],
            '24-70mm' => ['Unit Lensa', 'Tutup Depan', 'Tutup Belakang', 'Lens Hood', 'Pouch Lensa'],
            'Yamaha DBR12' => ['Unit Speaker Aktif', 'Kabel Power AC', 'Cover Pelindung'],
        ];

        foreach ($checklistDefaults as $keyword => $checklist) {
            Barang::query()
                ->where('nama_barang', 'like', "%{$keyword}%")
                ->update(['kelengkapan_standar' => $checklist]);
        }

        // 2. Verify primary demo penyewa KYC (so demo checkout works smoothly)
        $verifiedKycPath = 'kyc/seed-kyc-penyewa-demo.png';
        if ($pngBinary !== false && ! Storage::disk('local')->exists($verifiedKycPath)) {
            Storage::disk('local')->put($verifiedKycPath, $pngBinary);
        }

        $penyewa->updateQuietly([
            'no_whatsapp' => $penyewa->no_whatsapp ?: ($penyewa->no_hp ?: '081234567899'),
            'kyc_foto_path' => $verifiedKycPath,
            'kyc_status' => 'terverifikasi',
            'kyc_catatan' => 'Identitas KTP sesuai dan telah diverifikasi.',
            'is_blacklisted' => false,
            'blacklist_alasan' => null,
            'suspended_at' => null,
        ]);

        // 3. Seed 1 penyewa awaiting KYC verification (with private KTP placeholder)
        $pendingKycPath = 'kyc/seed-kyc-pending-demo.png';
        if ($pngBinary !== false && ! Storage::disk('local')->exists($pendingKycPath)) {
            Storage::disk('local')->put($pendingKycPath, $pngBinary);
        }

        User::query()->updateOrCreate(
            ['email' => 'rina.kyc@sewaalat.test'],
            [
                'name' => 'Rina Fotografi (Menunggu KYC)',
                'nik_identitas' => '3273011505960008',
                'password' => 'password',
                'role' => 'penyewa',
                'no_hp' => '081398765432',
                'no_whatsapp' => '081398765432',
                'alamat' => 'Jl. Dago Atas No. 22, Bandung',
                'kyc_foto_path' => $pendingKycPath,
                'kyc_status' => 'menunggu_verifikasi',
                'kyc_catatan' => null,
                'is_active' => true,
                'is_blacklisted' => false,
                'email_verified_at' => now(),
            ],
        );

        // 4. Seed 1 blacklisted penyewa account with clear reason
        User::query()->updateOrCreate(
            ['email' => 'budi.blacklist@sewaalat.test'],
            [
                'name' => 'Budi Santoso (Blacklist)',
                'nik_identitas' => '3175021808900003',
                'password' => 'password',
                'role' => 'penyewa',
                'no_hp' => '081511112222',
                'no_whatsapp' => '081511112222',
                'alamat' => 'Jl. Tebet Timur No. 7, Jakarta Selatan',
                'kyc_status' => 'ditolak',
                'kyc_catatan' => 'Riwayat pelanggaran pengembalian.',
                'is_active' => true,
                'is_blacklisted' => true,
                'blacklist_alasan' => 'Terlambat mengembalikan peralatan > 7 hari tanpa konfirmasi dan merusak aksesoris lensa.',
                'suspended_at' => now()->subDays(5),
                'email_verified_at' => now(),
            ],
        );

        // 5. Add before inspection on active Phase 2A deposit rental if present
        $beforeDemoPhoto = 'inspeksi/seed-before-demo.png';
        $afterDemoPhoto = 'inspeksi/seed-after-demo.png';
        if ($pngBinary !== false) {
            if (! Storage::disk('public')->exists($beforeDemoPhoto)) {
                Storage::disk('public')->put($beforeDemoPhoto, $pngBinary);
            }
            if (! Storage::disk('public')->exists($afterDemoPhoto)) {
                Storage::disk('public')->put($afterDemoPhoto, $pngBinary);
            }
        }

        $activeDepositRental = Penyewaan::query()
            ->with('units')
            ->where('kode_transaksi', 'SWA-DEMO-DEPOSIT-002')
            ->first();

        if ($activeDepositRental !== null && $activeDepositRental->units->isNotEmpty()) {
            $firstPivot = $activeDepositRental->units->first();
            if ($firstPivot !== null) {
                InspeksiUnit::query()->firstOrCreate(
                    [
                        'penyewaan_unit_id' => $firstPivot->id,
                        'tipe' => 'serah_terima',
                    ],
                    [
                        'checklist_kelengkapan' => [
                            ['item' => 'Unit Speaker Aktif', 'ada' => true],
                            ['item' => 'Kabel Power AC', 'ada' => true],
                            ['item' => 'Cover Pelindung', 'ada' => true],
                        ],
                        'kondisi' => 'baik',
                        'catatan' => 'Kondisi fisik mulus, suara jernih saat tes fungsi.',
                        'foto_path' => $beforeDemoPhoto,
                        'petugas_id' => $petugas->id,
                    ],
                );
            }
        }

        // 6. Seed 1 completed rental with Before-After inspection & damage fine
        $kamera = Barang::query()->where('nama_barang', 'like', '%Sony Alpha A7 IV%')->first();
        if ($kamera !== null) {
            $camUnit = UnitBarang::query()
                ->where('id_barang', $kamera->id_barang)
                ->orderBy('kode_aset')
                ->first();

            $completedRental = Penyewaan::query()->updateOrCreate(
                ['kode_transaksi' => 'SWA-DEMO-INSPEKSI-004'],
                [
                    'id_penyewa' => $penyewa->id,
                    'id_petugas' => $petugas->id,
                    'id_barang' => $kamera->id_barang,
                    'jumlah_sewa' => 1,
                    'tgl_sewa' => now()->subDays(6)->toDateString(),
                    'tgl_kembali_rencana' => now()->subDays(4)->toDateString(),
                    'durasi_hari' => 2,
                    'total_biaya_sewa' => round(2 * (float) $kamera->tarif_sewa_harian, 2),
                    'status_pembayaran' => 'lunas',
                    'metode_pembayaran' => 'transfer',
                    'status_verifikasi_bayar' => 'terverifikasi',
                    'jenis_jaminan' => 'deposit_uang',
                    'nominal_deposit' => 300000.00,
                    'status_deposit' => 'dipotong_denda',
                    'denda_kerusakan' => 150000.00,
                    'status' => 'dikembalikan',
                    'keperluan' => 'Dokumentasi outdoor (demo inspeksi before–after & denda kerusakan).',
                ],
            );

            if ($completedRental->items()->count() === 0) {
                PenyewaanItem::query()->create([
                    'penyewaan_id' => $completedRental->id_penyewaan,
                    'barang_id' => $kamera->id_barang,
                    'jumlah' => 1,
                    'tarif_harian_snapshot' => $kamera->tarif_sewa_harian,
                    'subtotal' => round(2 * (float) $kamera->tarif_sewa_harian, 2),
                ]);
            }

            if ($camUnit !== null) {
                $pivot = PenyewaanUnit::query()->firstOrCreate(
                    [
                        'id_penyewaan' => $completedRental->id_penyewaan,
                        'id_unit' => $camUnit->id_unit,
                    ],
                    [
                        'kondisi_keluar' => 'baik',
                        'kondisi_kembali' => 'rusak ringan',
                        'catatan_unit' => 'Tutup body hilang dan goresan tipis pada sisi bawah.',
                    ],
                );

                InspeksiUnit::query()->firstOrCreate(
                    ['penyewaan_unit_id' => $pivot->id, 'tipe' => 'serah_terima'],
                    [
                        'checklist_kelengkapan' => [
                            ['item' => 'Bodi Kamera', 'ada' => true],
                            ['item' => 'Tutup Body', 'ada' => true],
                            ['item' => 'Baterai NP-FZ100', 'ada' => true],
                            ['item' => 'Charger USB-C', 'ada' => true],
                            ['item' => 'Tas Kamera', 'ada' => true],
                        ],
                        'kondisi' => 'baik',
                        'catatan' => 'Seluruh kelengkapan lengkap, sensor bersih.',
                        'foto_path' => $beforeDemoPhoto,
                        'petugas_id' => $petugas->id,
                    ],
                );

                InspeksiUnit::query()->firstOrCreate(
                    ['penyewaan_unit_id' => $pivot->id, 'tipe' => 'pengembalian'],
                    [
                        'checklist_kelengkapan' => [
                            ['item' => 'Bodi Kamera', 'ada' => true],
                            ['item' => 'Tutup Body', 'ada' => false],
                            ['item' => 'Baterai NP-FZ100', 'ada' => true],
                            ['item' => 'Charger USB-C', 'ada' => true],
                            ['item' => 'Tas Kamera', 'ada' => true],
                        ],
                        'kondisi' => 'rusak ringan',
                        'catatan' => 'Tutup body tidak kembali, terdapat goresan tipis di baseplate.',
                        'foto_path' => $afterDemoPhoto,
                        'petugas_id' => $petugas->id,
                    ],
                );
            }

            Pengembalian::query()->firstOrCreate(
                ['id_penyewaan' => $completedRental->id_penyewaan],
                [
                    'id_petugas' => $petugas->id,
                    'tgl_kembali' => now()->subDays(3)->toDateString(),
                    'hari_terlambat' => 1,
                    'total_denda' => (float) $kamera->denda_per_hari,
                    'denda_kerusakan' => 150000.00,
                    'keterangan_denda_kerusakan' => 'Penggantian tutup body kamera & pembersihan goresan baseplate.',
                    'status_denda' => 'lunas',
                    'catatan_pengembalian' => 'Dipotong dari deposit keamanan Rp 300.000.',
                ],
            );
        }

        // 7. Seed mix of read & unread in-app notifications for Admin, Petugas, and Penyewa
        if ($admin->notifications()->count() === 0) {
            $admin->notify(new SewaNotification(
                title: 'Pengajuan Verifikasi KYC',
                message: 'Rina Fotografi mengajukan verifikasi identitas KYC dan menunggu peninjauan.',
                category: 'kyc',
                url: route('admin.users.index', ['kyc_status' => 'menunggu_verifikasi']),
            ));
            $admin->notify(new SewaNotification(
                title: 'Bukti Pembayaran Diunggah',
                message: 'Transaksi SWA-DEMO-MULTI-001 memiliki bukti transfer menunggu verifikasi.',
                category: 'pembayaran',
                url: route('dashboard'),
            ));
            $admin->notifications()->latest()->skip(1)->first()?->markAsRead();
        }

        if ($petugas->notifications()->count() === 0) {
            $petugas->notify(new SewaNotification(
                title: 'Pengajuan Sewa Multi-Alat Masuk',
                message: 'Transaksi SWA-DEMO-MULTI-001 menunggu pemeriksaan bukti bayar & serah terima.',
                category: 'penyewaan',
                url: route('petugas.antrean.index'),
            ));
            $petugas->notify(new SewaNotification(
                title: 'Pengajuan Verifikasi KYC',
                message: 'Rina Fotografi mengunggah dokumen KTP untuk review KYC.',
                category: 'kyc',
                url: route('petugas.antrean.index'),
            ));
            $petugas->notifications()->latest()->skip(1)->first()?->markAsRead();
        }

        if ($penyewa->notifications()->count() === 0) {
            $penyewa->notify(new SewaNotification(
                title: 'Verifikasi KYC Disetujui',
                message: 'Identitas KYC akun Anda telah terverifikasi. Anda bebas menyewa seluruh katalog.',
                category: 'kyc',
                url: route('profile.edit'),
            ));
            $penyewa->notify(new SewaNotification(
                title: 'Pengembalian Alat Selesai',
                message: 'Transaksi SWA-DEMO-INSPEKSI-004 selesai dikembalikan dengan rincian inspeksi Before–After.',
                category: 'pengembalian',
                url: route('penyewa.penyewaan.index', ['status' => 'dikembalikan']),
            ));
            $penyewa->notifications()->latest()->skip(1)->first()?->markAsRead();
        }
    }
}
