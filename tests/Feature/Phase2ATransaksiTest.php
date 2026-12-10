<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\PaketBundling;
use App\Models\PaketBundlingItem;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\Setting;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function createPhase2AFixtures(): array
{
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create();
    $otherPenyewa = User::factory()->penyewa()->create();

    $kategoriCam = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 3,
    ]);

    $kategoriAud = Kategori::query()->create([
        'kode_kategori' => 'AUD',
        'nama_kategori' => 'Audio & Mic',
        'kode_warna' => '#059669',
        'last_sequence' => 2,
    ]);

    $camera = Barang::query()->create([
        'id_kategori' => $kategoriCam->id_kategori,
        'nama_barang' => 'Sony Alpha A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 250000,
        'denda_per_hari' => 50000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
    ]);

    $mic = Barang::query()->create([
        'id_kategori' => $kategoriAud->id_kategori,
        'nama_barang' => 'Rode Wireless PRO',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 100000,
        'denda_per_hari' => 25000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
    ]);

    $camUnits = [
        UnitBarang::query()->create([
            'id_barang' => $camera->id_barang,
            'kode_aset' => 'CAM-0001',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]),
        UnitBarang::query()->create([
            'id_barang' => $camera->id_barang,
            'kode_aset' => 'CAM-0002',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]),
    ];

    $micUnits = [
        UnitBarang::query()->create([
            'id_barang' => $mic->id_barang,
            'kode_aset' => 'AUD-0001',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-B01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]),
        UnitBarang::query()->create([
            'id_barang' => $mic->id_barang,
            'kode_aset' => 'AUD-0002',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-B01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]),
    ];

    $paket = PaketBundling::query()->create([
        'nama_paket' => 'Paket Podcast & Liputan',
        'slug' => 'paket-podcast-liputan',
        'deskripsi' => '1x Sony A7 IV + 1x Rode Wireless PRO',
        'harga_paket_per_hari' => 300000,
        'is_active' => true,
    ]);

    PaketBundlingItem::query()->create([
        'paket_bundling_id' => $paket->id_paket,
        'barang_id' => $camera->id_barang,
        'jumlah' => 1,
    ]);
    PaketBundlingItem::query()->create([
        'paket_bundling_id' => $paket->id_paket,
        'barang_id' => $mic->id_barang,
        'jumlah' => 1,
    ]);

    return compact(
        'admin',
        'petugas',
        'penyewa',
        'otherPenyewa',
        'kategoriCam',
        'kategoriAud',
        'camera',
        'mic',
        'camUnits',
        'micUnits',
        'paket',
    );
}

test('multi-item and paket bundling cart checkout calculates accurate totals and respects dynamic active quota setting', function () {
    $ctx = createPhase2AFixtures();

    // Dynamic quota set to 1
    Setting::query()->updateOrCreate(
        ['key' => 'max_active_rentals'],
        ['value' => '1', 'group' => 'operasional'],
    );
    Setting::clearCache();

    // Checkout 1 paket (Rp 300.000/hari -> 1 cam + 1 mic) + 1 extra mic (Rp 100.000/hari) for 3 days
    // Expected total = (300.000 + 100.000) * 3 = 1.200.000.00
    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [
                ['barang_id' => $ctx['mic']->id_barang, 'jumlah' => 1],
            ],
            'pakets' => [
                ['paket_bundling_id' => $ctx['paket']->id_paket, 'jumlah' => 1],
            ],
            'tgl_sewa' => '2027-01-10',
            'tgl_kembali_rencana' => '2027-01-13',
            'metode_pembayaran' => 'transfer',
            'keperluan' => 'Produksi video profil perusahaan dan wawancara',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'))
        ->assertSessionHas('success');

    $penyewaan = Penyewaan::query()->with('items')->firstOrFail();

    expect($penyewaan->durasi_hari)->toBe(3);
    expect($penyewaan->jumlah_sewa)->toBe(3); // 1 camera + 1 mic from bundle + 1 standalone mic
    expect($penyewaan->total_biaya_sewa)->toBe('1200000.00');
    expect($penyewaan->metode_pembayaran)->toBe('transfer');
    expect($penyewaan->items)->toHaveCount(3);
    expect((float) $penyewaan->items->sum('subtotal'))->toBe(1200000.0);

    // 2nd active rental must be blocked because settings.max_active_rentals = 1
    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [
                ['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1],
            ],
            'tgl_sewa' => '2027-01-20',
            'tgl_kembali_rencana' => '2027-01-22',
            'metode_pembayaran' => 'tunai',
            'keperluan' => 'Pengajuan kedua yang melebihi kuota dinamis',
        ])
        ->assertSessionHasErrors('kuota');

    expect(Penyewaan::query()->count())->toBe(1);
});

test('date-range availability blocks overlapping over-booking, allows non-overlapping ranges, and excludes damaged units', function () {
    $ctx = createPhase2AFixtures();

    // Mark 1 camera unit as rusak -> usable stock becomes 1
    $ctx['camUnits'][1]->update(['status_unit' => 'rusak', 'kondisi_fisik' => 'rusak berat']);
    $ctx['camera']->update(['stok_tersedia' => 1]);

    // Availability JSON endpoint reports usable_stock=1, available_count=1 before booking
    $this->getJson(route('katalog.ketersediaan', [
        'barang' => $ctx['camera']->id_barang,
        'tgl_mulai' => '2027-02-05',
        'tgl_selesai' => '2027-02-07',
    ]))
        ->assertOk()
        ->assertJsonPath('usable_stock', 1)
        ->assertJsonPath('booked_qty', 0)
        ->assertJsonPath('available_qty', 1);

    // Penyewa 1 books 1 camera for 2027-02-05..2027-02-07
    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [
                ['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1],
            ],
            'tgl_sewa' => '2027-02-05',
            'tgl_kembali_rencana' => '2027-02-07',
            'metode_pembayaran' => 'qris',
            'keperluan' => 'Liputan konferensi teknologi',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'));

    // Endpoint now reports available_count=0 on overlapping date 2027-02-06..2027-02-08
    $this->getJson(route('katalog.ketersediaan', [
        'barang' => $ctx['camera']->id_barang,
        'tgl_mulai' => '2027-02-06',
        'tgl_selesai' => '2027-02-08',
    ]))
        ->assertOk()
        ->assertJsonPath('usable_stock', 1)
        ->assertJsonPath('booked_qty', 1)
        ->assertJsonPath('available_qty', 0);

    // Another penyewa attempting overlapping dates must be rejected
    $this->actingAs($ctx['otherPenyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [
                ['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1],
            ],
            'tgl_sewa' => '2027-02-07',
            'tgl_kembali_rencana' => '2027-02-09',
            'metode_pembayaran' => 'transfer',
            'keperluan' => 'Jadwal bentrok di hari terakhir',
        ])
        ->assertSessionHasErrors('jumlah_sewa');

    // Non-overlapping future dates (2027-02-10..2027-02-12) must succeed!
    $this->actingAs($ctx['otherPenyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [
                ['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1],
            ],
            'tgl_sewa' => '2027-02-10',
            'tgl_kembali_rencana' => '2027-02-12',
            'metode_pembayaran' => 'transfer',
            'keperluan' => 'Jadwal baru setelah selesai sewa pertama',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'))
        ->assertSessionHas('success');

    expect(Penyewaan::query()->count())->toBe(2);
});

test('private payment proof upload, verification, deposit management, and RBAC 403 protection work securely', function () {
    Storage::fake('local');
    Storage::fake('public');

    $ctx = createPhase2AFixtures();

    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [
                ['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1],
            ],
            'tgl_sewa' => '2027-03-01',
            'tgl_kembali_rencana' => '2027-03-03',
            'metode_pembayaran' => 'transfer',
            'keperluan' => 'Dokumentasi seminar nasional',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'));

    $penyewaan = Penyewaan::query()->firstOrFail();

    // Another penyewa cannot upload proof for someone else's rental
    $this->actingAs($ctx['otherPenyewa'])
        ->post(route('penyewa.penyewaan.bukti-bayar', $penyewaan), [
            'bukti_bayar' => UploadedFile::fake()->image('bukti-other.jpg'),
        ])
        ->assertForbidden();

    // Owner uploads payment proof -> saved to private `local` disk, NOT public disk
    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.bukti-bayar', $penyewaan), [
            'bukti_bayar' => UploadedFile::fake()->image('bukti-transfer.jpg'),
            'metode_pembayaran' => 'transfer',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $penyewaan->refresh();
    expect($penyewaan->bukti_bayar_path)->not->toBeNull();
    expect($penyewaan->status_verifikasi_bayar)->toBe('menunggu');
    Storage::disk('local')->assertExists($penyewaan->bukti_bayar_path);
    Storage::disk('public')->assertMissing($penyewaan->bukti_bayar_path);
    expect(LogAktivitas::query()->where('aksi', 'UNGGAH_BUKTI_BAYAR')->exists())->toBeTrue();

    // Private file access protection: guest -> redirect to login, other penyewa -> 403
    auth()->logout();
    $this->get(route('private-files.bukti-bayar', $penyewaan))
        ->assertRedirect(route('login'));

    $this->actingAs($ctx['otherPenyewa'])
        ->get(route('private-files.bukti-bayar', $penyewaan))
        ->assertForbidden();

    // Owner, Petugas, and Admin receive 200 OK
    $this->actingAs($ctx['penyewa'])
        ->get(route('private-files.bukti-bayar', $penyewaan))
        ->assertOk();

    $this->actingAs($ctx['petugas'])
        ->get(route('private-files.bukti-bayar', $penyewaan))
        ->assertOk();

    $this->actingAs($ctx['admin'])
        ->get(route('private-files.bukti-bayar', $penyewaan))
        ->assertOk();

    // Rejecting proof without reason fails validation
    $this->actingAs($ctx['petugas'])
        ->post(route('transaksi.verifikasi-bayar', $penyewaan), [
            'keputusan' => 'ditolak',
            'catatan_verifikasi_bayar' => '',
        ])
        ->assertSessionHasErrors('catatan_verifikasi_bayar');

    // Reject with reason works
    $this->actingAs($ctx['petugas'])
        ->post(route('transaksi.verifikasi-bayar', $penyewaan), [
            'keputusan' => 'ditolak',
            'catatan_verifikasi_bayar' => 'Nominal transfer kurang Rp 50.000.',
        ])
        ->assertRedirect();

    expect($penyewaan->refresh()->status_verifikasi_bayar)->toBe('ditolak');
    expect($penyewaan->status_pembayaran)->toBe('belum_bayar');
    expect(LogAktivitas::query()->where('aksi', 'VERIFIKASI_BAYAR_DITOLAK')->exists())->toBeTrue();

    // Approve payment proof -> marks terverifikasi + lunas
    $this->actingAs($ctx['petugas'])
        ->post(route('transaksi.verifikasi-bayar', $penyewaan), [
            'keputusan' => 'terverifikasi',
            'catatan_verifikasi_bayar' => 'Mutasi BCA sesuai.',
        ])
        ->assertRedirect();

    expect($penyewaan->refresh()->status_verifikasi_bayar)->toBe('terverifikasi');
    expect($penyewaan->status_pembayaran)->toBe('lunas');
    expect(LogAktivitas::query()->where('aksi', 'VERIFIKASI_BAYAR_TERVERIFIKASI')->exists())->toBeTrue();

    // Update deposit by petugas
    $this->actingAs($ctx['petugas'])
        ->patch(route('transaksi.deposit', $penyewaan), [
            'jenis_jaminan' => 'deposit_uang',
            'nominal_deposit' => 500000,
            'status_deposit' => 'ditahan',
        ])
        ->assertRedirect();

    expect($penyewaan->refresh()->jenis_jaminan)->toBe('deposit_uang');
    expect($penyewaan->nominal_deposit)->toBe('500000.00');
    expect($penyewaan->status_deposit)->toBe('ditahan');
    expect(LogAktivitas::query()->where('aksi', 'UPDATE_DEPOSIT')->exists())->toBeTrue();

    // Penyewa cannot verify payment or modify deposit
    $this->actingAs($ctx['penyewa'])
        ->post(route('transaksi.verifikasi-bayar', $penyewaan), ['keputusan' => 'terverifikasi'])
        ->assertForbidden();

    $this->actingAs($ctx['penyewa'])
        ->patch(route('transaksi.deposit', $penyewaan), [
            'jenis_jaminan' => 'tanpa_jaminan',
            'status_deposit' => 'dikembalikan',
        ])
        ->assertForbidden();
});

test('multi-item handover, multi-item receipt PDF, and multi-item return with deposit settlement work end-to-end', function () {
    $ctx = createPhase2AFixtures();

    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [
                ['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1],
                ['barang_id' => $ctx['mic']->id_barang, 'jumlah' => 1],
            ],
            'tgl_sewa' => '2027-04-01',
            'tgl_kembali_rencana' => '2027-04-03',
            'metode_pembayaran' => 'tunai',
            'keperluan' => 'Syuting iklan produk',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'));

    $penyewaan = Penyewaan::query()->firstOrFail();

    // Handover with 1 camera unit + 1 mic unit + deposit
    $this->actingAs($ctx['petugas'])
        ->post(route('petugas.antrean.approve', $penyewaan), [
            'unit_ids' => [$ctx['camUnits'][0]->id_unit, $ctx['micUnits'][0]->id_unit],
            'status_pembayaran' => 'lunas',
            'jenis_jaminan' => 'deposit_uang',
            'nominal_deposit' => 300000,
        ])
        ->assertRedirect(route('petugas.antrean.index', ['tab' => 'disetujui']));

    expect($penyewaan->refresh()->status)->toBe('disetujui');
    expect($penyewaan->status_deposit)->toBe('ditahan');
    expect($ctx['camera']->refresh()->stok_tersedia)->toBe(1);
    expect($ctx['mic']->refresh()->stok_tersedia)->toBe(1);

    // Multi-item thermal & A5 receipt PDFs render cleanly
    foreach (['thermal', 'a5'] as $format) {
        $pdf = $this->actingAs($ctx['petugas'])
            ->get(route('struk.show', ['penyewaan' => $penyewaan->id_penyewaan, 'format' => $format]));

        $pdf->assertOk();
        expect((string) $pdf->headers->get('content-type'))->toContain('application/pdf');
        expect($pdf->getContent())->toStartWith('%PDF');
    }

    // Return late by 2 days -> daily fine = 50.000 (cam) + 25.000 (mic) = 75.000/day -> 150.000 total
    $this->actingAs($ctx['petugas'])
        ->post(route('petugas.pengembalian.store', $penyewaan), [
            'tgl_kembali' => '2027-04-05',
            'status_denda' => 'lunas',
            'status_deposit' => 'dikembalikan',
            'units' => [
                [
                    'id_unit' => $ctx['camUnits'][0]->id_unit,
                    'kondisi_kembali' => 'baik',
                    'is_hilang' => false,
                ],
                [
                    'id_unit' => $ctx['micUnits'][0]->id_unit,
                    'kondisi_kembali' => 'baik',
                    'is_hilang' => false,
                ],
            ],
        ])
        ->assertRedirect(route('petugas.pengembalian.index'));

    $pengembalian = Pengembalian::query()->where('id_penyewaan', $penyewaan->id_penyewaan)->firstOrFail();
    expect($pengembalian->hari_terlambat)->toBe(2);
    expect($pengembalian->total_denda)->toBe('150000.00');
    expect($penyewaan->refresh()->status)->toBe('dikembalikan');
    expect($penyewaan->status_deposit)->toBe('dikembalikan');
    expect($ctx['camera']->refresh()->stok_tersedia)->toBe(2);
    expect($ctx['mic']->refresh()->stok_tersedia)->toBe(2);
});

test('admin store settings and paket bundling enforce strict admin-only RBAC and persist updates', function () {
    Storage::fake('public');

    $ctx = createPhase2AFixtures();

    // Non-admins receive 403 Forbidden
    foreach ([$ctx['petugas'], $ctx['penyewa']] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->get(route('admin.settings.index'))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->post(route('admin.settings.update'), [
                'nama_toko' => 'Hack Store',
                'max_active_rentals' => 99,
            ])
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->get(route('admin.paket-bundling.index'))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->post(route('admin.paket-bundling.store'), [
                'nama_paket' => 'Paket Ilegal',
                'harga_paket_per_hari' => 100000,
                'items' => [['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1]],
            ])
            ->assertForbidden();
    }

    // Admin can view & update settings including logo & QRIS
    $this->actingAs($ctx['admin'])
        ->get(route('admin.settings.index'))
        ->assertOk();

    $this->actingAs($ctx['admin'])
        ->post(route('admin.settings.update'), [
            'nama_toko' => 'SewaAlat Pro Bandung',
            'tagline_toko' => 'Sewa Kamera & Audio QR',
            'alamat_gudang' => 'Jl. Braga No. 88, Bandung',
            'no_whatsapp' => '6281200001111',
            'jam_operasional' => '08:00 - 21:00 WIB',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '9998887776',
            'atas_nama_rekening' => 'PT SewaAlat Pro',
            'max_active_rentals' => 4,
            'footer_struk' => 'Terima kasih sudah menyewa di SewaAlat Pro.',
            'logo_toko' => UploadedFile::fake()->image('logo.png'),
            'qris_image' => UploadedFile::fake()->image('qris.png'),
        ])
        ->assertRedirect(route('admin.settings.index'))
        ->assertSessionHas('success');

    expect(Setting::getValue('nama_toko'))->toBe('SewaAlat Pro Bandung');
    expect(Setting::getValue('max_active_rentals'))->toBe('4');
    Storage::disk('public')->assertExists((string) Setting::getValue('logo_toko'));
    Storage::disk('public')->assertExists((string) Setting::getValue('qris_image'));
    expect(LogAktivitas::query()->where('aksi', 'UPDATE_PENGATURAN')->exists())->toBeTrue();

    // Admin CRUD Paket Bundling
    $this->actingAs($ctx['admin'])
        ->post(route('admin.paket-bundling.store'), [
            'nama_paket' => 'Paket Liputan Hemat',
            'deskripsi' => 'Bundling kamera dan audio lengkap',
            'harga_paket_per_hari' => 280000,
            'is_active' => true,
            'items' => [
                ['barang_id' => $ctx['camera']->id_barang, 'jumlah' => 1],
                ['barang_id' => $ctx['mic']->id_barang, 'jumlah' => 1],
            ],
        ])
        ->assertRedirect(route('admin.paket-bundling.index'))
        ->assertSessionHas('success');

    $createdPaket = PaketBundling::query()->where('nama_paket', 'Paket Liputan Hemat')->firstOrFail();
    expect($createdPaket->items()->count())->toBe(2);

    $this->actingAs($ctx['admin'])
        ->delete(route('admin.paket-bundling.destroy', $createdPaket))
        ->assertRedirect(route('admin.paket-bundling.index'));

    expect(PaketBundling::query()->where('id_paket', $createdPaket->id_paket)->exists())->toBeFalse();
});
