<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\UnitBarang;
use App\Models\User;

function createRentalFixtures(): array
{
    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 3,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Sony A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 200000,
        'denda_per_hari' => 50000,
        'stok_total' => 3,
        'stok_tersedia' => 3,
    ]);

    $units = [];
    for ($i = 1; $i <= 3; $i++) {
        $units[] = UnitBarang::query()->create([
            'id_barang' => $barang->id_barang,
            'kode_aset' => sprintf('CAM-%04d', $i),
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]);
    }

    return [$kategori, $barang, $units];
}

test('penyewa enforces max 3 active rentals and locks rental cost snapshot', function () {
    [$kategori, $barang] = createRentalFixtures();
    $penyewa = User::factory()->penyewa()->create();

    $this->actingAs($penyewa)->get(route('penyewa.katalog.index'))->assertOk();
    $this->actingAs($penyewa)->get(route('penyewa.penyewaan.create'))->assertOk();

    // Create 3 active rentals (2 days × 1 unit × 200.000 = 400.000)
    for ($i = 1; $i <= 3; $i++) {
        $this->actingAs($penyewa)
            ->post(route('penyewa.penyewaan.store'), [
                'id_barang' => $barang->id_barang,
                'jumlah_sewa' => 1,
                'tgl_sewa' => '2026-12-07',
                'tgl_kembali_rencana' => '2026-12-09',
                'keperluan' => "Proyek liputan ke-{$i}",
            ])
            ->assertRedirect(route('penyewa.penyewaan.index'))
            ->assertSessionHas('success');
    }

    $first = Penyewaan::query()->firstOrFail();
    expect($first->durasi_hari)->toBe(2);
    expect($first->total_biaya_sewa)->toBe('400000.00');

    // 4th concurrent active rental must be rejected
    $this->actingAs($penyewa)
        ->post(route('penyewa.penyewaan.store'), [
            'id_barang' => $barang->id_barang,
            'jumlah_sewa' => 1,
            'tgl_sewa' => '2026-12-07',
            'tgl_kembali_rencana' => '2026-12-08',
            'keperluan' => 'Pengajuan ke-4 yang harus ditolak',
        ])
        ->assertSessionHasErrors('kuota');

    expect(Penyewaan::query()->where('id_penyewa', $penyewa->id)->count())->toBe(3);

    // Master tarif change must NOT mutate existing rental snapshot
    $barang->update(['tarif_sewa_harian' => 500000]);
    expect($first->refresh()->total_biaya_sewa)->toBe('400000.00');

    // Observer logged PENGAJUAN_SEWA
    expect(LogAktivitas::query()->where('aksi', 'PENGAJUAN_SEWA')->count())->toBe(3);
});

test('petugas rejects with mandatory reason and approves handover with QR lookup preventing double-booking', function () {
    [$kategori, $barang, $units] = createRentalFixtures();
    $penyewa = User::factory()->penyewa()->create();
    $petugas = User::factory()->petugas()->create();

    // Two pending rentals
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barang->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-09',
        'keperluan' => 'Syuting dokumenter 1',
    ]);
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barang->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-09',
        'keperluan' => 'Syuting dokumenter 2',
    ]);

    [$rental1, $rental2] = Penyewaan::query()->orderBy('id_penyewaan')->get()->all();

    // Reject without reason fails validation
    $this->actingAs($petugas)
        ->post(route('petugas.antrean.reject', $rental2), ['catatan_penolakan' => ''])
        ->assertSessionHasErrors('catatan_penolakan');

    // Lookup JSON endpoint works
    $this->actingAs($petugas)
        ->getJson(route('petugas.unit-lookup', 'CAM-0001'))
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('unit.kode_aset', 'CAM-0001')
        ->assertJsonPath('unit.status_unit', 'tersedia');

    // Approve rental1 with unit1
    $this->actingAs($petugas)
        ->post(route('petugas.antrean.approve', $rental1), [
            'unit_ids' => [$units[0]->id_unit],
            'status_pembayaran' => 'lunas',
        ])
        ->assertRedirect(route('petugas.antrean.index', ['tab' => 'disetujui']));

    expect($rental1->refresh()->status)->toBe('disetujui');
    expect($rental1->status_pembayaran)->toBe('lunas');
    expect($units[0]->refresh()->status_unit)->toBe('dipinjam');
    expect($barang->refresh()->stok_tersedia)->toBe(2);

    // Lookup now reports active_penyewaan
    $this->actingAs($petugas)
        ->getJson(route('petugas.unit-lookup', 'CAM-0001'))
        ->assertOk()
        ->assertJsonPath('unit.status_unit', 'dipinjam')
        ->assertJsonPath('active_penyewaan.kode_transaksi', $rental1->kode_transaksi);

    // Attempting to approve rental2 using the SAME unit1 must fail (no double booking)
    $this->actingAs($petugas)
        ->post(route('petugas.antrean.approve', $rental2), [
            'unit_ids' => [$units[0]->id_unit],
            'status_pembayaran' => 'belum_bayar',
        ])
        ->assertSessionHasErrors('unit_ids');

    expect($rental2->refresh()->status)->toBe('menunggu');

    // Reject rental2 with valid reason
    $this->actingAs($petugas)
        ->post(route('petugas.antrean.reject', $rental2), [
            'catatan_penolakan' => 'Jadwal pemakaian bentrok dengan perawatan alat.',
        ])
        ->assertRedirect(route('petugas.antrean.index'));

    expect($rental2->refresh()->status)->toBe('ditolak');
    expect(LogAktivitas::query()->where('aksi', 'STATUS_DISETUJUI')->exists())->toBeTrue();
    expect(LogAktivitas::query()->where('aksi', 'STATUS_DITOLAK')->exists())->toBeTrue();
});

test('pengembalian calculates late fines accurately, handles early returns, and keeps rusak berat out of stock', function () {
    [$kategori, $barang, $units] = createRentalFixtures();
    $penyewa = User::factory()->penyewa()->create();
    $petugas = User::factory()->petugas()->create();

    // Rental A: 2 units, due 2026-12-09, returned LATE on 2026-12-12 (3 days late -> 3 * 2 * 50.000 = 300.000)
    // Unit 1 returns baik (available), Unit 2 returns rusak berat (rusak -> NOT available!)
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barang->id_barang,
        'jumlah_sewa' => 2,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-09',
        'keperluan' => 'Produksi video komersial',
    ]);

    $rentalLate = Penyewaan::query()->firstOrFail();

    $this->actingAs($petugas)->post(route('petugas.antrean.approve', $rentalLate), [
        'unit_ids' => [$units[0]->id_unit, $units[1]->id_unit],
        'status_pembayaran' => 'lunas',
    ]);

    expect($barang->refresh()->stok_tersedia)->toBe(1);

    $this->actingAs($petugas)
        ->post(route('petugas.pengembalian.store', $rentalLate), [
            'tgl_kembali' => '2026-12-12',
            'status_denda' => 'belum_lunas',
            'catatan_pengembalian' => 'Unit kedua jatuh saat pemakaian.',
            'units' => [
                [
                    'id_unit' => $units[0]->id_unit,
                    'kondisi_kembali' => 'baik',
                    'is_hilang' => false,
                ],
                [
                    'id_unit' => $units[1]->id_unit,
                    'kondisi_kembali' => 'rusak berat',
                    'is_hilang' => false,
                    'catatan_unit' => 'LCD retak dan shutter macet',
                ],
            ],
        ])
        ->assertRedirect(route('petugas.pengembalian.index'));

    $pengembalianLate = Pengembalian::query()->where('id_penyewaan', $rentalLate->id_penyewaan)->firstOrFail();
    expect($pengembalianLate->hari_terlambat)->toBe(3);
    expect($pengembalianLate->total_denda)->toBe('300000.00');
    expect($pengembalianLate->status_denda)->toBe('belum_lunas');

    expect($units[0]->refresh()->status_unit)->toBe('tersedia');
    expect($units[1]->refresh()->status_unit)->toBe('rusak');
    // Only unit0 + unit2 are tersedia (unit1 is rusak!)
    expect($barang->refresh()->stok_tersedia)->toBe(2);

    // Mark fine paid
    $this->actingAs($petugas)
        ->patch(route('petugas.pengembalian.lunas-denda', $pengembalianLate))
        ->assertRedirect();

    expect($pengembalianLate->refresh()->status_denda)->toBe('lunas');
    expect(LogAktivitas::query()->where('aksi', 'PENGEMBALIAN_ALAT')->exists())->toBeTrue();
    expect(LogAktivitas::query()->where('aksi', 'PELUNASAN_DENDA')->exists())->toBeTrue();

    // Rental B: Early return (due 2026-12-10, returned 2026-12-08) -> 0 late days, 0 fine, tidak_ada
    $this->actingAs($penyewa)->post(route('penyewa.penyewaan.store'), [
        'id_barang' => $barang->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-07',
        'tgl_kembali_rencana' => '2026-12-10',
        'keperluan' => 'Sesi foto singkat',
    ]);

    $rentalEarly = Penyewaan::query()->latest('id_penyewaan')->firstOrFail();
    $this->actingAs($petugas)->post(route('petugas.antrean.approve', $rentalEarly), [
        'unit_ids' => [$units[2]->id_unit],
        'status_pembayaran' => 'lunas',
    ]);

    $this->actingAs($petugas)->post(route('petugas.pengembalian.store', $rentalEarly), [
        'tgl_kembali' => '2026-12-08',
        'units' => [
            [
                'id_unit' => $units[2]->id_unit,
                'kondisi_kembali' => 'baik',
                'is_hilang' => false,
            ],
        ],
    ]);

    $pengembalianEarly = Pengembalian::query()->where('id_penyewaan', $rentalEarly->id_penyewaan)->firstOrFail();
    expect($pengembalianEarly->hari_terlambat)->toBe(0);
    expect($pengembalianEarly->total_denda)->toBe('0.00');
    expect($pengembalianEarly->status_denda)->toBe('tidak_ada');
    expect($barang->refresh()->stok_tersedia)->toBe(2);
});
