<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\AssetCodeGeneratorService;
use App\Services\UnitBarangService;
use Inertia\Testing\AssertableInertia as Assert;

test('edge case 1: 4th concurrent active rental is rejected with HTTP 422 and quota frees after rejection or return', function () {
    $penyewa = User::factory()->penyewa()->create();
    $petugas = User::factory()->petugas()->create();

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 0,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Sony A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 250000,
        'denda_per_hari' => 50000,
        'stok_total' => 0,
        'stok_tersedia' => 0,
    ]);

    $unitService = app(UnitBarangService::class);
    for ($i = 0; $i < 4; $i++) {
        $unitService->createUnit([
            'id_barang' => $barang->id_barang,
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]);
    }

    for ($i = 1; $i <= 3; $i++) {
        $this->actingAs($penyewa)
            ->postJson(route('penyewa.penyewaan.store'), [
                'id_barang' => $barang->id_barang,
                'jumlah_sewa' => 1,
                'tgl_sewa' => '2026-12-07',
                'tgl_kembali_rencana' => '2026-12-09',
                'keperluan' => "Pengajuan aktif ke-{$i}",
            ])
            ->assertRedirect(route('penyewa.penyewaan.index'));
    }

    // 4th concurrent active rental MUST fail with HTTP 422
    $this->actingAs($penyewa)
        ->postJson(route('penyewa.penyewaan.store'), [
            'id_barang' => $barang->id_barang,
            'jumlah_sewa' => 1,
            'tgl_sewa' => '2026-12-07',
            'tgl_kembali_rencana' => '2026-12-08',
            'keperluan' => 'Pengajuan ke-4 melebihi kuota',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['kuota'])
        ->assertJsonPath('errors.kuota.0', 'Anda telah mencapai batas maksimal 3 transaksi penyewaan aktif.');

    // Rejecting 1 pending request frees 1 active quota slot
    $firstPending = Penyewaan::query()->firstOrFail();
    $this->actingAs($petugas)
        ->post(route('petugas.antrean.reject', $firstPending), [
            'catatan_penolakan' => 'Jadwal pemakaian tidak tersedia.',
        ])
        ->assertRedirect(route('petugas.antrean.index'));

    $this->actingAs($penyewa)
        ->post(route('penyewa.penyewaan.store'), [
            'id_barang' => $barang->id_barang,
            'jumlah_sewa' => 1,
            'tgl_sewa' => '2026-12-07',
            'tgl_kembali_rencana' => '2026-12-08',
            'keperluan' => 'Pengajuan pengganti setelah penolakan',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'));
});

test('edge case 2: stock exhaustion and non-available unit handover are rejected without negative stock', function () {
    $penyewa = User::factory()->penyewa()->create();
    $petugas = User::factory()->petugas()->create();

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'AUD',
        'nama_kategori' => 'Audio',
        'kode_warna' => '#16A34A',
        'last_sequence' => 0,
    ]);

    $barangUnit = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Speaker Yamaha DBR12',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 150000,
        'denda_per_hari' => 30000,
        'stok_total' => 0,
        'stok_tersedia' => 0,
    ]);

    $unitService = app(UnitBarangService::class);
    $unitTersedia = $unitService->createUnit([
        'id_barang' => $barangUnit->id_barang,
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);
    $unitRusak = $unitService->createUnit([
        'id_barang' => $barangUnit->id_barang,
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'rusak',
        'kondisi_fisik' => 'rusak berat',
    ]);

    // Requesting more than stok_tersedia (1) fails with 422
    $this->actingAs($penyewa)
        ->postJson(route('penyewa.penyewaan.store'), [
            'id_barang' => $barangUnit->id_barang,
            'jumlah_sewa' => 2,
            'tgl_sewa' => '2026-12-07',
            'tgl_kembali_rencana' => '2026-12-08',
            'keperluan' => 'Acara seminar kantor',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['jumlah_sewa']);

    // Create 2 valid pending requests on non-overlapping dates for 1 unit each
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barangUnit->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-08',
        'keperluan' => 'Acara 1',
    ]);
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barangUnit->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-10',
        'tgl_kembali_rencana' => '2026-12-11',
        'keperluan' => 'Acara 2',
    ]);

    [$trx1, $trx2] = Penyewaan::query()->orderBy('id_penyewaan')->get()->all();

    // Handover using rusak unit is rejected
    $this->actingAs($petugas)
        ->postJson(route('petugas.antrean.approve', $trx1), [
            'unit_ids' => [$unitRusak->id_unit],
            'status_pembayaran' => 'lunas',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unit_ids']);

    // Handover using available unit succeeds -> stok_tersedia = 0
    $this->actingAs($petugas)
        ->post(route('petugas.antrean.approve', $trx1), [
            'unit_ids' => [$unitTersedia->id_unit],
            'status_pembayaran' => 'lunas',
        ])
        ->assertRedirect();

    expect($barangUnit->refresh()->stok_tersedia)->toBe(0);

    // Second handover attempting to use already dipinjam unit is rejected -> stock stays 0 (never negative)
    $this->actingAs($petugas)
        ->postJson(route('petugas.antrean.approve', $trx2), [
            'unit_ids' => [$unitTersedia->id_unit],
            'status_pembayaran' => 'lunas',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unit_ids']);

    expect($barangUnit->refresh()->stok_tersedia)->toBe(0);
});

test('edge case 3: monotonic AssetCodeGeneratorService never reuses soft-deleted codes and preserves rental history', function () {
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create();

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'TLS',
        'nama_kategori' => 'Perkakas',
        'kode_warna' => '#EA580C',
        'last_sequence' => 0,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Bor Bosch GBH 2-26',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 80000,
        'denda_per_hari' => 20000,
        'stok_total' => 0,
        'stok_tersedia' => 0,
    ]);

    $unitService = app(UnitBarangService::class);
    $u1 = $unitService->createUnit([
        'id_barang' => $barang->id_barang,
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-C01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);
    $u2 = $unitService->createUnit([
        'id_barang' => $barang->id_barang,
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-C01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    expect($u1->kode_aset)->toBe('TLS-0001');
    expect($u2->kode_aset)->toBe('TLS-0002');

    // Complete a rental cycle with u1
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barang->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-08',
        'keperluan' => 'Renovasi ruang studio',
    ]);
    $trx = Penyewaan::query()->firstOrFail();

    $this->actingAs($petugas)->post(route('petugas.antrean.approve', $trx), [
        'unit_ids' => [$u1->id_unit],
        'status_pembayaran' => 'lunas',
    ]);
    $this->actingAs($petugas)->post(route('petugas.pengembalian.store', $trx), [
        'tgl_kembali' => '2026-12-08',
        'units' => [
            ['id_unit' => $u1->id_unit, 'kondisi_kembali' => 'baik', 'is_hilang' => false],
        ],
    ]);

    // Soft-delete u1
    $this->actingAs($admin)->delete(route('admin.unit-barang.destroy', $u1))->assertRedirect();
    expect(UnitBarang::withTrashed()->find($u1->id_unit)?->deleted_at)->not->toBeNull();
    expect($kategori->refresh()->last_sequence)->toBe(2);

    // Next generated code MUST be TLS-0003 (never reuses TLS-0001)
    $nextCode = app(AssetCodeGeneratorService::class)->generateNextCode($kategori->id_kategori);
    expect($nextCode)->toBe('TLS-0003');
    expect($kategori->refresh()->last_sequence)->toBe(3);

    // Historical rental still renders soft-deleted unit detail without error
    $this->actingAs($penyewa)
        ->get(route('penyewa.penyewaan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('penyewaans.data.0.units.0.unit.kode_aset', 'TLS-0001')
        );

    $this->actingAs($petugas)
        ->get(route('petugas.antrean.show', $trx))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('penyewaan.units.0.unit.kode_aset', 'TLS-0001')
        );
});

test('edge case 4 & 5: exact financial calculations and rusak berat or hilang returns do not restore stok_tersedia', function () {
    $penyewa = User::factory()->penyewa()->create();
    $petugas = User::factory()->petugas()->create();

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'OUT',
        'nama_kategori' => 'Outdoor',
        'kode_warna' => '#9333EA',
        'last_sequence' => 0,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Tenda Eiger 4P',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 75000,
        'denda_per_hari' => 20000,
        'stok_total' => 0,
        'stok_tersedia' => 0,
    ]);

    $unitService = app(UnitBarangService::class);
    $u1 = $unitService->createUnit([
        'id_barang' => $barang->id_barang,
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);
    $u2 = $unitService->createUnit([
        'id_barang' => $barang->id_barang,
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    // Same-day rental charges minimum 1 day: 1 * 2 * 75.000 = 150.000
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barang->id_barang,
        'jumlah_sewa' => 2,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-07',
        'keperluan' => 'Camping sehari',
    ]);

    $trx = Penyewaan::query()->firstOrFail();
    expect($trx->durasi_hari)->toBe(1);
    expect($trx->total_biaya_sewa)->toBe('150000.00');

    $this->actingAs($petugas)->post(route('petugas.antrean.approve', $trx), [
        'unit_ids' => [$u1->id_unit, $u2->id_unit],
        'status_pembayaran' => 'lunas',
    ]);
    expect($barang->refresh()->stok_tersedia)->toBe(0);

    // Return 2 days late: 2 * 2 * 20.000 = 80.000; u1 rusak berat, u2 hilang -> stok_tersedia MUST remain 0!
    $this->actingAs($petugas)->post(route('petugas.pengembalian.store', $trx), [
        'tgl_kembali' => '2026-12-09',
        'status_denda' => 'belum_lunas',
        'units' => [
            ['id_unit' => $u1->id_unit, 'kondisi_kembali' => 'rusak berat', 'is_hilang' => false],
            ['id_unit' => $u2->id_unit, 'kondisi_kembali' => 'baik', 'is_hilang' => true],
        ],
    ]);

    $ret = Pengembalian::query()->where('id_penyewaan', $trx->id_penyewaan)->firstOrFail();
    expect($ret->hari_terlambat)->toBe(2);
    expect($ret->total_denda)->toBe('80000.00');
    expect($ret->status_denda)->toBe('belum_lunas');

    expect($u1->refresh()->status_unit)->toBe('rusak');
    expect($u2->refresh()->status_unit)->toBe('hilang');
    expect($barang->refresh()->stok_tersedia)->toBe(0);
});

test('edge case 6 & 7: strict RBAC across all roles and complete automatic audit trail on /log-aktivitas', function () {
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create();

    $adminRoutes = [
        route('admin.users.index'),
        route('admin.kategori.index'),
        route('admin.barang.index'),
        route('admin.unit-barang.index'),
        route('admin.cetak-stiker.index'),
        route('admin.laporan.index'),
        route('admin.log-aktivitas.index'),
    ];
    $petugasRoutes = [
        route('petugas.antrean.index'),
        route('petugas.pengembalian.index'),
        route('petugas.scanner.index'),
        route('petugas.stock-opname.index'),
    ];
    $penyewaRoutes = [
        route('penyewa.katalog.index'),
        route('penyewa.penyewaan.index'),
        route('penyewa.penyewaan.create'),
    ];

    foreach ($adminRoutes as $url) {
        $this->actingAs($petugas)->get($url)->assertForbidden();
        $this->actingAs($penyewa)->get($url)->assertForbidden();
    }
    foreach ($petugasRoutes as $url) {
        $this->actingAs($admin)->get($url)->assertForbidden();
        $this->actingAs($penyewa)->get($url)->assertForbidden();
    }
    foreach ($penyewaRoutes as $url) {
        $this->actingAs($admin)->get($url)->assertForbidden();
        $this->actingAs($petugas)->get($url)->assertForbidden();
    }

    // Trigger full auditable flow & verify /log-aktivitas displays every automatic entry
    $kategori = Kategori::query()->create([
        'kode_kategori' => 'IT',
        'nama_kategori' => 'IT',
        'kode_warna' => '#0284C7',
        'last_sequence' => 0,
    ]);
    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'ThinkPad T14',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 150000,
        'denda_per_hari' => 50000,
        'stok_total' => 0,
        'stok_tersedia' => 0,
    ]);

    $unit = app(UnitBarangService::class)->createUnit([
        'id_barang' => $barang->id_barang,
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barang->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-08',
        'keperluan' => 'Pelatihan staf',
    ]);
    $trx = Penyewaan::query()->firstOrFail();

    $this->actingAs($petugas)->post(route('petugas.antrean.approve', $trx), [
        'unit_ids' => [$unit->id_unit],
        'status_pembayaran' => 'lunas',
    ]);
    $this->actingAs($petugas)->post(route('petugas.pengembalian.store', $trx), [
        'tgl_kembali' => '2026-12-09',
        'status_denda' => 'belum_lunas',
        'units' => [
            ['id_unit' => $unit->id_unit, 'kondisi_kembali' => 'baik', 'is_hilang' => false],
        ],
    ]);

    $ret = Pengembalian::query()->where('id_penyewaan', $trx->id_penyewaan)->firstOrFail();
    $this->actingAs($petugas)->patch(route('petugas.pengembalian.lunas-denda', $ret));

    $recordedActions = LogAktivitas::query()->pluck('aksi')->all();

    expect($recordedActions)->toContain('REGISTRASI_UNIT');
    expect($recordedActions)->toContain('PENGAJUAN_SEWA');
    expect($recordedActions)->toContain('STATUS_DISETUJUI');
    expect($recordedActions)->toContain('UPDATE_UNIT');
    expect($recordedActions)->toContain('PEMBAYARAN_LUNAS');
    expect($recordedActions)->toContain('PENGEMBALIAN_ALAT');
    expect($recordedActions)->toContain('STATUS_DIKEMBALIKAN');
    expect($recordedActions)->toContain('PELUNASAN_DENDA');

    $this->actingAs($admin)
        ->get(route('admin.log-aktivitas.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/LogAktivitas/Index')
            ->where('logs.total', count($recordedActions))
        );
});
