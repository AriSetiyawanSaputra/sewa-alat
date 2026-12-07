<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\StockOpname;
use App\Models\StockOpnameDetail;
use App\Models\UnitBarang;
use App\Models\User;

test('petugas runs stock opname, classifies cocok/salah_lokasi/hilang while excluding dipinjam, and exports PDF', function () {
    $petugas = User::factory()->petugas()->create();

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 4,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Sony A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 300000,
        'denda_per_hari' => 75000,
        'stok_total' => 4,
        'stok_tersedia' => 3,
    ]);

    // Unit 1: Gudang Utama, tersedia -> will be scanned -> cocok
    $u1 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    // Unit 2: Gudang Utama, tersedia -> NOT scanned -> hilang
    $u2 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0002',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    // Unit 3: Cabang Selatan, tersedia -> scanned in Gudang Utama -> salah_lokasi
    $u3 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0003',
        'lokasi_gudang' => 'Cabang Selatan',
        'kode_rak' => 'ZONA-A1',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    // Unit 4: Gudang Utama, dipinjam -> NOT scanned -> MUST NOT be marked hilang!
    $u4 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0004',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'dipinjam',
        'kondisi_fisik' => 'baik',
    ]);

    $this->actingAs($petugas)->get(route('petugas.stock-opname.index'))->assertOk();

    // Start session
    $this->actingAs($petugas)
        ->post(route('petugas.stock-opname.store'), [
            'lokasi_gudang' => 'Gudang Utama',
            'catatan' => 'Audit bulanan gudang utama',
        ])
        ->assertRedirect();

    $opname = StockOpname::query()->firstOrFail();
    expect($opname->status)->toBe('berjalan');

    $this->actingAs($petugas)->get(route('petugas.stock-opname.show', $opname))->assertOk();

    // Sync partial scan (u1)
    $this->actingAs($petugas)
        ->post(route('petugas.stock-opname.sync', $opname), [
            'kode_asets' => [$u1->kode_aset],
            'catatan' => 'Baru scan rak A',
        ])
        ->assertRedirect(route('petugas.stock-opname.show', $opname));

    // Finalize with additional offline scan (u3 from Cabang Selatan)
    $this->actingAs($petugas)
        ->post(route('petugas.stock-opname.finalize', $opname), [
            'kode_asets' => [$u1->kode_aset, $u3->kode_aset],
            'catatan' => 'Audit selesai',
        ])
        ->assertRedirect(route('petugas.stock-opname.show', $opname));

    expect($opname->refresh()->status)->toBe('selesai');

    $details = StockOpnameDetail::query()
        ->where('id_opname', $opname->id_opname)
        ->pluck('status_temuan', 'id_unit');

    expect($details[$u1->id_unit])->toBe('cocok');
    expect($details[$u2->id_unit])->toBe('hilang');
    expect($details[$u3->id_unit])->toBe('salah_lokasi');
    expect($details->has($u4->id_unit))->toBeFalse();

    // Audit trail recorded start & finalize
    expect(LogAktivitas::query()->where('aksi', 'MULAI_STOCK_OPNAME')->exists())->toBeTrue();
    expect(LogAktivitas::query()->where('aksi', 'SELESAI_STOCK_OPNAME')->exists())->toBeTrue();

    // Petugas Berita Acara PDF export returns valid PDF
    $pdfResponse = $this->actingAs($petugas)->get(route('petugas.stock-opname.pdf', $opname));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');
    expect(str_starts_with((string) $pdfResponse->getContent(), '%PDF-'))->toBeTrue();
});

test('admin can filter audit log and export all four PDF reports with strict RBAC', function () {
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create();

    $opname = StockOpname::query()->create([
        'id_petugas' => $petugas->id,
        'lokasi_gudang' => 'Gudang Utama',
        'tgl_opname' => now()->toDateString(),
        'status' => 'selesai',
        'catatan' => 'Sesi demo laporan',
    ]);

    // Admin pages load cleanly
    $this->actingAs($admin)
        ->get(route('admin.log-aktivitas.index', [
            'id_user' => $admin->id,
            'tgl_mulai' => now()->subDays(7)->toDateString(),
            'tgl_selesai' => now()->toDateString(),
        ]))
        ->assertOk();

    $this->actingAs($admin)->get(route('admin.laporan.index'))->assertOk();

    // All 4 Admin PDF exports return valid PDF binaries
    $reportRoutes = [
        route('admin.laporan.pendapatan-sewa', ['tgl_mulai' => now()->startOfMonth()->toDateString(), 'tgl_selesai' => now()->toDateString()]),
        route('admin.laporan.denda', ['tgl_mulai' => now()->startOfMonth()->toDateString(), 'tgl_selesai' => now()->toDateString()]),
        route('admin.laporan.inventaris-aset', ['mode' => 'download']),
        route('admin.laporan.berita-acara-opname', $opname),
    ];

    foreach ($reportRoutes as $url) {
        $response = $this->actingAs($admin)->get($url);
        $response->assertOk();
        expect($response->headers->get('content-type'))->toContain('application/pdf');
        expect(str_starts_with((string) $response->getContent(), '%PDF-'))->toBeTrue();
    }

    // RBAC blocks non-admin from audit log & laporan, and blocks non-petugas from stock opname
    $this->actingAs($petugas)->get(route('admin.log-aktivitas.index'))->assertForbidden();
    $this->actingAs($petugas)->get(route('admin.laporan.index'))->assertForbidden();
    $this->actingAs($penyewa)->get(route('admin.laporan.pendapatan-sewa'))->assertForbidden();
    $this->actingAs($penyewa)->get(route('petugas.stock-opname.index'))->assertForbidden();
});
