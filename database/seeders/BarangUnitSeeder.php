<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BarangUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $catalog = [
            [
                'kode_kategori' => 'CAM',
                'nama_barang' => 'Sony Alpha A7 IV Body',
                'barcode_pabrik' => '4548736133730',
                'merk_model' => 'Sony ILCE-7M4',
                'tipe_pelabelan' => 'unit',
                'tarif_sewa_harian' => 350000.00,
                'denda_per_hari' => 100000.00,
                'deskripsi' => 'Kamera mirrorless full-frame 33MP untuk kebutuhan foto dan produksi video profesional.',
                'units' => [
                    [
                        'nomor_seri' => 'SN-A7M4-2026001',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-A01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => 'SN-A7M4-2026002',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-A01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => 'SN-A7M4-2026003',
                        'lokasi_gudang' => 'Cabang Selatan',
                        'kode_rak' => 'ZONA-A1',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                ],
            ],
            [
                'kode_kategori' => 'CAM',
                'nama_barang' => 'Lensa Sony FE 24-70mm f/2.8 GM II',
                'barcode_pabrik' => '4548736134072',
                'merk_model' => 'Sony SEL2470GM2',
                'tipe_pelabelan' => 'unit',
                'tarif_sewa_harian' => 200000.00,
                'denda_per_hari' => 50000.00,
                'deskripsi' => 'Lensa zoom standar G Master bukaan konstan f/2.8 dengan bobot ringan.',
                'units' => [
                    [
                        'nomor_seri' => 'SN-GM2470-2026001',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-A02',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => 'SN-GM2470-2026002',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-A02',
                        'status_unit' => 'rusak',
                        'kondisi_fisik' => 'rusak berat',
                    ],
                ],
            ],
            [
                'kode_kategori' => 'CAM',
                'nama_barang' => 'Baterai Cadangan Sony NP-FZ100 (Boks)',
                'barcode_pabrik' => '4548736064522',
                'merk_model' => 'Sony NP-FZ100',
                'tipe_pelabelan' => 'boks',
                'tarif_sewa_harian' => 20000.00,
                'denda_per_hari' => 5000.00,
                'stok_total' => 10,
                'stok_tersedia' => 10,
                'deskripsi' => 'Baterai isi ulang kapasitas tinggi untuk seri Sony Alpha, dicatat per boks/stok.',
                'units' => [],
            ],
            [
                'kode_kategori' => 'AUD',
                'nama_barang' => 'Speaker Aktif Yamaha DBR12',
                'barcode_pabrik' => '4957812556842',
                'merk_model' => 'Yamaha DBR12',
                'tipe_pelabelan' => 'unit',
                'tarif_sewa_harian' => 175000.00,
                'denda_per_hari' => 50000.00,
                'deskripsi' => 'Speaker aktif 12 inci 1000W untuk kebutuhan acara, seminar, dan panggung.',
                'units' => [
                    [
                        'nomor_seri' => 'SN-DBR12-2026001',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-B01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => 'SN-DBR12-2026002',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-B01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                ],
            ],
            [
                'kode_kategori' => 'AUD',
                'nama_barang' => 'Kabel XLR Neutrik 10 Meter',
                'barcode_pabrik' => '7613187001234',
                'merk_model' => 'Canare L-4E6S / Neutrik',
                'tipe_pelabelan' => 'bendera',
                'tarif_sewa_harian' => 25000.00,
                'denda_per_hari' => 10000.00,
                'deskripsi' => 'Kabel mikrofon balanced XLR 10 meter dengan konektor Neutrik dan label bendera.',
                'units' => [
                    [
                        'nomor_seri' => null,
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-B03',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => null,
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-B03',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => null,
                        'lokasi_gudang' => 'Cabang Selatan',
                        'kode_rak' => 'ZONA-B2',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                ],
            ],
            [
                'kode_kategori' => 'TLS',
                'nama_barang' => 'Mesin Bor Hammer Bosch GBH 2-26',
                'barcode_pabrik' => '3165140846998',
                'merk_model' => 'Bosch GBH 2-26 DRE',
                'tipe_pelabelan' => 'unit',
                'tarif_sewa_harian' => 85000.00,
                'denda_per_hari' => 25000.00,
                'deskripsi' => 'Rotary hammer drill SDS-plus 800W untuk pekerjaan konstruksi dan instalasi.',
                'units' => [
                    [
                        'nomor_seri' => 'SN-GBH226-2026001',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-C01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => 'SN-GBH226-2026002',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-C01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'rusak ringan',
                    ],
                ],
            ],
            [
                'kode_kategori' => 'OUT',
                'nama_barang' => 'Tenda Dome Eiger 4 Orang',
                'barcode_pabrik' => '8999911004567',
                'merk_model' => 'Eiger Guardian 4P',
                'tipe_pelabelan' => 'unit',
                'tarif_sewa_harian' => 75000.00,
                'denda_per_hari' => 20000.00,
                'deskripsi' => 'Tenda dome double-layer waterproof kapasitas 4 orang lengkap dengan frame alloy.',
                'units' => [
                    [
                        'nomor_seri' => 'SN-EGR4P-2026001',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-D01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => 'SN-EGR4P-2026002',
                        'lokasi_gudang' => 'Cabang Selatan',
                        'kode_rak' => 'ZONA-D1',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                ],
            ],
            [
                'kode_kategori' => 'IT',
                'nama_barang' => 'Laptop Lenovo ThinkPad T14 Gen 4',
                'barcode_pabrik' => '0197529123456',
                'merk_model' => 'Lenovo ThinkPad T14 G4',
                'tipe_pelabelan' => 'unit',
                'tarif_sewa_harian' => 150000.00,
                'denda_per_hari' => 50000.00,
                'deskripsi' => 'Laptop operasional Core i7, RAM 16GB, SSD 512GB untuk pelatihan dan presentasi.',
                'units' => [
                    [
                        'nomor_seri' => 'SN-T14G4-2026001',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-E01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                    [
                        'nomor_seri' => 'SN-T14G4-2026002',
                        'lokasi_gudang' => 'Gudang Utama',
                        'kode_rak' => 'RAK-E01',
                        'status_unit' => 'tersedia',
                        'kondisi_fisik' => 'baik',
                    ],
                ],
            ],
        ];

        $this->cleanupOldSeedPhotos();

        DB::transaction(function () use ($catalog): void {
            foreach ($catalog as $item) {
                /** @var Kategori $kategori */
                $kategori = Kategori::query()
                    ->where('kode_kategori', $item['kode_kategori'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $fotoPath = $this->copyLocalSeedPhoto($item['nama_barang']);

                $barang = Barang::query()->create([
                    'id_kategori' => $kategori->id_kategori,
                    'nama_barang' => $item['nama_barang'],
                    'barcode_pabrik' => $item['barcode_pabrik'],
                    'merk_model' => $item['merk_model'],
                    'tipe_pelabelan' => $item['tipe_pelabelan'],
                    'tarif_sewa_harian' => $item['tarif_sewa_harian'],
                    'denda_per_hari' => $item['denda_per_hari'],
                    'stok_total' => $item['stok_total'] ?? 0,
                    'stok_tersedia' => $item['stok_tersedia'] ?? 0,
                    'deskripsi' => $item['deskripsi'],
                    'foto' => $fotoPath,
                ]);

                if (in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
                    foreach ($item['units'] as $unitData) {
                        $kategori->last_sequence += 1;
                        $kategori->save();

                        $kodeAset = sprintf('%s-%04d', $kategori->kode_kategori, $kategori->last_sequence);

                        UnitBarang::query()->create([
                            'id_barang' => $barang->id_barang,
                            'kode_aset' => $kodeAset,
                            'nomor_seri' => $unitData['nomor_seri'],
                            'lokasi_gudang' => $unitData['lokasi_gudang'],
                            'kode_rak' => $unitData['kode_rak'],
                            'status_unit' => $unitData['status_unit'],
                            'kondisi_fisik' => $unitData['kondisi_fisik'],
                        ]);
                    }

                    $stokTotal = UnitBarang::query()
                        ->where('id_barang', $barang->id_barang)
                        ->count();

                    $stokTersedia = UnitBarang::query()
                        ->where('id_barang', $barang->id_barang)
                        ->where('status_unit', 'tersedia')
                        ->count();

                    $barang->update([
                        'stok_total' => $stokTotal,
                        'stok_tersedia' => $stokTersedia,
                    ]);
                }
            }
        });
    }

    /**
     * Remove previously copied seed photos (barang/seed-*) to prevent stale files accumulating.
     */
    private function cleanupOldSeedPhotos(): void
    {
        $disk = Storage::disk('public');

        if (! $disk->exists('barang')) {
            return;
        }

        foreach ($disk->files('barang') as $filePath) {
            if (str_starts_with(basename($filePath), 'seed-')) {
                $disk->delete($filePath);
            }
        }
    }

    /**
     * Locate a local product image by slug in database/seeders/assets/barang/
     * and copy it into public storage under barang/seed-<slug>.<ext>.
     */
    private function copyLocalSeedPhoto(string $namaBarang): ?string
    {
        $slug = Str::slug($namaBarang);
        $assetsDir = database_path('seeders/assets/barang');

        foreach (['webp', 'jpg', 'jpeg', 'png'] as $extension) {
            $sourcePath = $assetsDir.DIRECTORY_SEPARATOR."{$slug}.{$extension}";

            if (File::isFile($sourcePath)) {
                $targetPath = "barang/seed-{$slug}.{$extension}";
                Storage::disk('public')->put($targetPath, File::get($sourcePath));

                return $targetPath;
            }
        }

        return null;
    }
}
