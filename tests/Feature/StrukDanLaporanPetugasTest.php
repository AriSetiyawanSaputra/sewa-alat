<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;

function createSampleRentalContext(): array
{
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create(['name' => 'Budi Petugas']);
    $penyewa = User::factory()->penyewa()->create([
        'name' => 'Siti Penyewa',
        'nik_identitas' => '3171000000009999',
        'no_hp' => '081299998888',
        'alamat' => 'Jl. Sudirman No. 10, Jakarta',
    ]);

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 2,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Sony Alpha A7 IV',
        'merk_model' => 'Sony ILCE-7M4',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 300000,
        'denda_per_hari' => 75000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
    ]);

    $unit1 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0001',
        'nomor_seri' => 'SN-A7IV-001',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    $unit2 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0002',
        'nomor_seri' => 'SN-A7IV-002',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    return compact('admin', 'petugas', 'penyewa', 'kategori', 'barang', 'unit1', 'unit2');
}

test('petugas and admin can generate thermal and a5 receipt PDFs for disetujui and dikembalikan rentals', function () {
    $ctx = createSampleRentalContext();

    $disetujui = Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261209-0001',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-09',
        'tgl_kembali_rencana' => '2026-12-11',
        'durasi_hari' => 2,
        'total_biaya_sewa' => 600000,
        'status_pembayaran' => 'lunas',
        'status' => 'disetujui',
        'keperluan' => 'Liputan acara',
    ]);

    PenyewaanUnit::query()->create([
        'id_penyewaan' => $disetujui->id_penyewaan,
        'id_unit' => $ctx['unit1']->id_unit,
        'kondisi_keluar' => 'baik',
    ]);

    $dikembalikan = Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261207-0002',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-05',
        'tgl_kembali_rencana' => '2026-12-07',
        'durasi_hari' => 2,
        'total_biaya_sewa' => 600000,
        'status_pembayaran' => 'lunas',
        'status' => 'dikembalikan',
        'keperluan' => 'Produksi video',
    ]);

    PenyewaanUnit::query()->create([
        'id_penyewaan' => $dikembalikan->id_penyewaan,
        'id_unit' => $ctx['unit2']->id_unit,
        'kondisi_keluar' => 'baik',
        'kondisi_kembali' => 'baik',
    ]);

    Pengembalian::query()->create([
        'id_penyewaan' => $dikembalikan->id_penyewaan,
        'id_petugas' => $ctx['petugas']->id,
        'tgl_kembali' => '2026-12-09',
        'hari_terlambat' => 2,
        'total_denda' => 150000,
        'status_denda' => 'lunas',
        'catatan_pengembalian' => 'Kembali lengkap',
    ]);

    foreach ([$disetujui, $dikembalikan] as $rental) {
        foreach (['thermal', 'a5'] as $format) {
            $response = $this->actingAs($ctx['petugas'])
                ->get(route('struk.show', ['penyewaan' => $rental->id_penyewaan, 'format' => $format]));

            $response->assertOk();
            expect((string) $response->headers->get('content-type'))->toContain('application/pdf');
            expect($response->getContent())->toStartWith('%PDF');
        }
    }

    // Admin is also permitted to access transaction receipts
    $adminResponse = $this->actingAs($ctx['admin'])
        ->get(route('struk.show', ['penyewaan' => $disetujui->id_penyewaan, 'format' => 'a5', 'mode' => 'download']));

    $adminResponse->assertOk();
    expect((string) $adminResponse->headers->get('content-type'))->toContain('application/pdf');
    expect((string) $adminResponse->headers->get('content-disposition'))->toContain('attachment');
});

test('receipt generation rejects menunggu and ditolak rentals safely', function () {
    $ctx = createSampleRentalContext();

    $menunggu = Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261209-0010',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-09',
        'tgl_kembali_rencana' => '2026-12-10',
        'durasi_hari' => 1,
        'total_biaya_sewa' => 300000,
        'status_pembayaran' => 'belum_bayar',
        'status' => 'menunggu',
        'keperluan' => 'Dokumentasi',
    ]);

    $ditolak = Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261209-0011',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-09',
        'tgl_kembali_rencana' => '2026-12-10',
        'durasi_hari' => 1,
        'total_biaya_sewa' => 300000,
        'status_pembayaran' => 'belum_bayar',
        'status' => 'ditolak',
        'keperluan' => 'Dokumentasi',
        'catatan_penolakan' => 'Jadwal penuh',
    ]);

    $this->actingAs($ctx['petugas'])
        ->get(route('struk.show', $menunggu))
        ->assertUnprocessable();

    $this->actingAs($ctx['petugas'])
        ->get(route('struk.show', $ditolak))
        ->assertUnprocessable();
});

test('penyewa cannot access receipt PDF or petugas operational report endpoints', function () {
    $ctx = createSampleRentalContext();

    $disetujui = Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261209-0020',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-09',
        'tgl_kembali_rencana' => '2026-12-10',
        'durasi_hari' => 1,
        'total_biaya_sewa' => 300000,
        'status_pembayaran' => 'lunas',
        'status' => 'disetujui',
        'keperluan' => 'Event',
    ]);

    $this->actingAs($ctx['penyewa'])
        ->get(route('struk.show', $disetujui))
        ->assertForbidden();

    $this->actingAs($ctx['penyewa'])
        ->get(route('petugas.laporan.index'))
        ->assertForbidden();

    $this->actingAs($ctx['penyewa'])
        ->get(route('petugas.laporan.pdf'))
        ->assertForbidden();
});

test('petugas operational report filters by date range, status, and payment status and exports PDF', function () {
    $ctx = createSampleRentalContext();

    // Matching transaction: in range, dikembalikan, lunas, with fine
    $returnedPaid = Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261208-0101',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-08',
        'tgl_kembali_rencana' => '2026-12-09',
        'durasi_hari' => 1,
        'total_biaya_sewa' => 300000,
        'status_pembayaran' => 'lunas',
        'status' => 'dikembalikan',
        'keperluan' => 'Workshop',
    ]);

    Pengembalian::query()->create([
        'id_penyewaan' => $returnedPaid->id_penyewaan,
        'id_petugas' => $ctx['petugas']->id,
        'tgl_kembali' => '2026-12-10',
        'hari_terlambat' => 1,
        'total_denda' => 75000,
        'status_denda' => 'lunas',
    ]);

    // In range, disetujui, belum_bayar
    Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261209-0102',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 2,
        'tgl_sewa' => '2026-12-09',
        'tgl_kembali_rencana' => '2026-12-11',
        'durasi_hari' => 2,
        'total_biaya_sewa' => 1200000,
        'status_pembayaran' => 'belum_bayar',
        'status' => 'disetujui',
        'keperluan' => 'Konser',
    ]);

    // Outside range (should be excluded)
    Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261101-0103',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-11-01',
        'tgl_kembali_rencana' => '2026-11-02',
        'durasi_hari' => 1,
        'total_biaya_sewa' => 300000,
        'status_pembayaran' => 'lunas',
        'status' => 'dikembalikan',
        'keperluan' => 'Bulan lalu',
    ]);

    // Filter date range 2026-12-07..2026-12-09 -> gets 2 transactions
    $this->actingAs($ctx['petugas'])
        ->get(route('petugas.laporan.index', [
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-09',
            'status' => 'semua',
            'status_pembayaran' => 'semua',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Petugas/Laporan/Index')
            ->has('transaksi.data', 2)
            ->where('summary.total_transaksi', 2)
            ->where('summary.unit_disewa', 2)
            ->where('summary.unit_kembali', 1)
            ->where('summary.total_biaya_sewa', 1500000)
            ->where('summary.total_denda', 75000)
        );

    // Filter by status=dikembalikan & status_pembayaran=lunas -> gets only 1 transaction
    $this->actingAs($ctx['petugas'])
        ->get(route('petugas.laporan.index', [
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-09',
            'status' => 'dikembalikan',
            'status_pembayaran' => 'lunas',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Petugas/Laporan/Index')
            ->has('transaksi.data', 1)
            ->where('transaksi.data.0.kode_transaksi', 'SEWA-20261208-0101')
            ->where('summary.total_biaya_sewa', 300000)
            ->where('summary.total_denda', 75000)
        );

    // Export operational PDF with active filters
    $pdfResponse = $this->actingAs($ctx['petugas'])
        ->get(route('petugas.laporan.pdf', [
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-09',
            'status' => 'semua',
            'status_pembayaran' => 'semua',
            'mode' => 'download',
        ]));

    $pdfResponse->assertOk();
    expect((string) $pdfResponse->headers->get('content-type'))->toContain('application/pdf');
    expect($pdfResponse->getContent())->toStartWith('%PDF');
});

test('handover approval and return completion flash receipt_penyewaan for immediate printing', function () {
    $ctx = createSampleRentalContext();

    $pending = Penyewaan::query()->create([
        'kode_transaksi' => 'SEWA-20261209-0201',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-09',
        'tgl_kembali_rencana' => '2026-12-10',
        'durasi_hari' => 1,
        'total_biaya_sewa' => 300000,
        'status_pembayaran' => 'belum_bayar',
        'status' => 'menunggu',
        'keperluan' => 'Dokumentasi',
    ]);

    $this->actingAs($ctx['petugas'])
        ->post(route('petugas.antrean.approve', $pending), [
            'unit_ids' => [$ctx['unit1']->id_unit],
            'status_pembayaran' => 'lunas',
        ])
        ->assertRedirect(route('petugas.antrean.index', ['tab' => 'disetujui']))
        ->assertSessionHas('success')
        ->assertSessionHas('receipt_penyewaan.id_penyewaan', $pending->id_penyewaan)
        ->assertSessionHas('receipt_penyewaan.type', 'serah_terima');

    $this->actingAs($ctx['petugas'])
        ->post(route('petugas.pengembalian.store', $pending), [
            'tgl_kembali' => '2026-12-10',
            'status_pembayaran' => 'lunas',
            'status_denda' => 'belum_lunas',
            'units' => [
                [
                    'id_unit' => $ctx['unit1']->id_unit,
                    'kondisi_kembali' => 'baik',
                    'is_hilang' => false,
                ],
            ],
        ])
        ->assertRedirect(route('petugas.pengembalian.index'))
        ->assertSessionHas('success')
        ->assertSessionHas('receipt_penyewaan.id_penyewaan', $pending->id_penyewaan)
        ->assertSessionHas('receipt_penyewaan.type', 'pengembalian');
});
