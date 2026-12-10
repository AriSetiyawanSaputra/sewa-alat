<?php

use App\Models\Barang;
use App\Models\InspeksiUnit;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\Setting;
use App\Models\UnitBarang;
use App\Models\User;
use App\Notifications\SewaNotification;
use App\Services\WhatsappReminderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function createPhase2BFixtures(): array
{
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create([
        'no_hp' => '0812-3456-7890',
        'no_whatsapp' => '0812-3456-7890',
        'alamat' => 'Jl. Kemang Selatan No. 12, Jakarta',
    ]);
    $otherPenyewa = User::factory()->penyewa()->create();

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 2,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Sony Alpha A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 250000,
        'denda_per_hari' => 50000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
        'kelengkapan_standar' => ['Bodi Kamera', 'Baterai', 'Charger', 'Tutup Lensa'],
    ]);

    $units = [
        UnitBarang::query()->create([
            'id_barang' => $barang->id_barang,
            'kode_aset' => 'CAM-0001',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]),
        UnitBarang::query()->create([
            'id_barang' => $barang->id_barang,
            'kode_aset' => 'CAM-0002',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ]),
    ];

    return compact('admin', 'petugas', 'penyewa', 'otherPenyewa', 'kategori', 'barang', 'units');
}

test('before-after inspection records checklists and photos, separates damage fine from late fine, syncs broken stock, and renders PDF', function () {
    Storage::fake('public');

    $ctx = createPhase2BFixtures();

    // Create rental (2 days × 250.000 = 500.000)
    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [['barang_id' => $ctx['barang']->id_barang, 'jumlah' => 1]],
            'tgl_sewa' => '2027-05-01',
            'tgl_kembali_rencana' => '2027-05-03',
            'metode_pembayaran' => 'tunai',
            'keperluan' => 'Produksi dokumenter lapangan',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'));

    $penyewaan = Penyewaan::query()->firstOrFail();

    // Handover with Before inspection checklist + photo + deposit Rp 200.000
    $this->actingAs($ctx['petugas'])
        ->post(route('petugas.antrean.approve', $penyewaan), [
            'unit_ids' => [$ctx['units'][0]->id_unit],
            'status_pembayaran' => 'lunas',
            'jenis_jaminan' => 'deposit_uang',
            'nominal_deposit' => 200000,
            'inspeksi' => [
                [
                    'id_unit' => $ctx['units'][0]->id_unit,
                    'kondisi' => 'baik',
                    'catatan' => 'Sensor bersih, seluruh aksesoris lengkap.',
                    'checklist' => [
                        ['item' => 'Bodi Kamera', 'ada' => true],
                        ['item' => 'Tutup Lensa', 'ada' => true],
                    ],
                    'foto' => UploadedFile::fake()->image('before-cam.jpg'),
                ],
            ],
        ])
        ->assertRedirect(route('petugas.antrean.index', ['tab' => 'disetujui']));

    $beforeInspection = InspeksiUnit::query()->where('tipe', 'serah_terima')->firstOrFail();
    expect($beforeInspection->foto_path)->not->toBeNull();
    Storage::disk('public')->assertExists($beforeInspection->foto_path);
    expect($beforeInspection->checklist_kelengkapan)->toHaveCount(2);
    expect(LogAktivitas::query()->where('aksi', 'INSPEKSI_SERAH_TERIMA')->exists())->toBeTrue();

    // Return late by 2 days (late fine = 2 × 50.000 = 100.000) + damage fine 250.000 + rusak berat
    $this->actingAs($ctx['petugas'])
        ->post(route('petugas.pengembalian.store', $penyewaan), [
            'tgl_kembali' => '2027-05-05',
            'status_denda' => 'belum_lunas',
            'status_deposit' => 'dipotong_denda',
            'denda_kerusakan' => 250000,
            'keterangan_denda_kerusakan' => 'LCD retak dan tutup lensa hilang',
            'catatan_pengembalian' => 'Unit masuk bengkel setelah kembali.',
            'units' => [
                [
                    'id_unit' => $ctx['units'][0]->id_unit,
                    'kondisi_kembali' => 'rusak berat',
                    'is_hilang' => false,
                    'catatan_unit' => 'LCD pecah',
                    'checklist' => [
                        ['item' => 'Bodi Kamera', 'ada' => true],
                        ['item' => 'Tutup Lensa', 'ada' => false],
                    ],
                    'foto' => UploadedFile::fake()->image('after-damage.jpg'),
                ],
            ],
        ])
        ->assertRedirect(route('petugas.pengembalian.index'));

    $pengembalian = Pengembalian::query()->where('id_penyewaan', $penyewaan->id_penyewaan)->firstOrFail();
    expect($pengembalian->hari_terlambat)->toBe(2);
    expect($pengembalian->total_denda)->toBe('100000.00');
    expect($pengembalian->denda_kerusakan)->toBe('250000.00');
    expect($pengembalian->keterangan_denda_kerusakan)->toBe('LCD retak dan tutup lensa hilang');
    expect($penyewaan->refresh()->denda_kerusakan)->toBe('250000.00');
    expect($penyewaan->status_deposit)->toBe('dipotong_denda');

    // Broken unit must become `rusak` and NOT restore stok_tersedia (only unit 2 remains tersedia = 1)
    expect($ctx['units'][0]->refresh()->status_unit)->toBe('rusak');
    expect($ctx['barang']->refresh()->stok_tersedia)->toBe(1);

    $afterInspection = InspeksiUnit::query()->where('tipe', 'pengembalian')->firstOrFail();
    expect($afterInspection->foto_path)->not->toBeNull();
    Storage::disk('public')->assertExists($afterInspection->foto_path);
    expect(LogAktivitas::query()->where('aksi', 'INSPEKSI_PENGEMBALIAN')->exists())->toBeTrue();

    // Receipt A5 & Thermal PDFs render cleanly with inspection & damage fine
    foreach (['thermal', 'a5'] as $format) {
        $pdf = $this->actingAs($ctx['petugas'])
            ->get(route('struk.show', ['penyewaan' => $penyewaan->id_penyewaan, 'format' => $format]));
        $pdf->assertOk();
        expect($pdf->getContent())->toStartWith('%PDF');
    }
});

test('private KYC upload enforces local disk storage, 403 RBAC isolation, review workflow, blacklist guard, and optional KYC requirement', function () {
    Storage::fake('local');
    Storage::fake('public');

    $ctx = createPhase2BFixtures();

    // Penyewa submits KYC with private identity photo
    $this->actingAs($ctx['penyewa'])
        ->post(route('kyc.submit'), [
            'nik_identitas' => '3174011205950001',
            'no_whatsapp' => '081234567890',
            'alamat' => 'Jl. Kemang Raya No. 45, Jakarta Selatan',
            'kyc_foto' => UploadedFile::fake()->image('ktp-penyewa.jpg'),
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    $ctx['penyewa']->refresh();
    expect($ctx['penyewa']->kyc_status)->toBe('menunggu_verifikasi');
    expect($ctx['penyewa']->kyc_foto_path)->not->toBeNull();
    Storage::disk('local')->assertExists($ctx['penyewa']->kyc_foto_path);
    Storage::disk('public')->assertMissing($ctx['penyewa']->kyc_foto_path);
    expect(LogAktivitas::query()->where('aksi', 'KYC_DIAJUKAN')->exists())->toBeTrue();

    // Private KYC endpoint security: guest -> redirect login, other penyewa -> 403, owner/petugas/admin -> 200
    auth()->logout();
    $this->get(route('private-files.kyc', $ctx['penyewa']))
        ->assertRedirect(route('login'));

    $this->actingAs($ctx['otherPenyewa'])
        ->get(route('private-files.kyc', $ctx['penyewa']))
        ->assertForbidden();

    $this->actingAs($ctx['penyewa'])
        ->get(route('private-files.kyc', $ctx['penyewa']))
        ->assertOk();

    $this->actingAs($ctx['petugas'])
        ->get(route('private-files.kyc', $ctx['penyewa']))
        ->assertOk();

    $this->actingAs($ctx['admin'])
        ->get(route('private-files.kyc', $ctx['penyewa']))
        ->assertOk();

    // Reject KYC without note fails validation; with note succeeds
    $this->actingAs($ctx['admin'])
        ->post(route('kyc.review', $ctx['penyewa']), [
            'keputusan' => 'ditolak',
            'kyc_catatan' => '',
        ])
        ->assertSessionHasErrors('kyc_catatan');

    $this->actingAs($ctx['petugas'])
        ->post(route('kyc.review', $ctx['penyewa']), [
            'keputusan' => 'ditolak',
            'kyc_catatan' => 'Foto KTP buram.',
        ])
        ->assertRedirect();

    expect($ctx['penyewa']->refresh()->kyc_status)->toBe('ditolak');
    expect(LogAktivitas::query()->where('aksi', 'KYC_DITOLAK')->exists())->toBeTrue();

    // Enable require_kyc_for_rental -> unverified penyewa is rejected on checkout
    Setting::query()->updateOrCreate(
        ['key' => 'require_kyc_for_rental'],
        ['value' => '1', 'group' => 'operasional'],
    );
    Setting::clearCache();

    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [['barang_id' => $ctx['barang']->id_barang, 'jumlah' => 1]],
            'tgl_sewa' => '2027-06-01',
            'tgl_kembali_rencana' => '2027-06-02',
            'keperluan' => 'Sewa sebelum KYC disetujui',
        ])
        ->assertSessionHasErrors('kyc');

    // Approve KYC -> now checkout works
    $this->actingAs($ctx['admin'])
        ->post(route('kyc.review', $ctx['penyewa']), [
            'keputusan' => 'terverifikasi',
        ])
        ->assertRedirect();

    expect($ctx['penyewa']->refresh()->kyc_status)->toBe('terverifikasi');
    expect(LogAktivitas::query()->where('aksi', 'KYC_TERVERIFIKASI')->exists())->toBeTrue();

    // Non-admins cannot blacklist users
    foreach ([$ctx['petugas'], $ctx['otherPenyewa']] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->patch(route('admin.users.blacklist', $ctx['penyewa']), [
                'is_blacklisted' => true,
                'blacklist_alasan' => 'Percobaan ilegal',
            ])
            ->assertForbidden();
    }

    // Admin blacklists penyewa -> checkout is strictly blocked
    $this->actingAs($ctx['admin'])
        ->patch(route('admin.users.blacklist', $ctx['penyewa']), [
            'is_blacklisted' => true,
            'blacklist_alasan' => 'Merusak kamera tanpa tanggung jawab',
        ])
        ->assertRedirect();

    expect($ctx['penyewa']->refresh()->is_blacklisted)->toBeTrue();
    expect(LogAktivitas::query()->where('aksi', 'BLACKLIST_PENGGUNA')->exists())->toBeTrue();

    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [['barang_id' => $ctx['barang']->id_barang, 'jumlah' => 1]],
            'tgl_sewa' => '2027-06-05',
            'tgl_kembali_rencana' => '2027-06-06',
            'keperluan' => 'Checkout saat akun blacklist',
        ])
        ->assertSessionHasErrors('blacklist');

    expect(Penyewaan::query()->count())->toBe(0);
});

test('in-app notifications dispatch synchronously with owner-only read actions and WhatsApp helper normalizes Indonesian numbers', function () {
    $ctx = createPhase2BFixtures();

    // Rental submission triggers synchronous notification for Petugas & Admin
    $this->actingAs($ctx['penyewa'])
        ->post(route('penyewa.penyewaan.store'), [
            'items' => [['barang_id' => $ctx['barang']->id_barang, 'jumlah' => 1]],
            'tgl_sewa' => '2027-07-01',
            'tgl_kembali_rencana' => '2027-07-03',
            'metode_pembayaran' => 'transfer',
            'keperluan' => 'Liputan acara tahunan',
        ])
        ->assertRedirect(route('penyewa.penyewaan.index'));

    $penyewaan = Penyewaan::query()->firstOrFail();

    expect($ctx['petugas']->unreadNotifications()->count())->toBe(1);
    expect($ctx['admin']->unreadNotifications()->count())->toBe(1);

    $petugasNotif = $ctx['petugas']->unreadNotifications()->firstOrFail();

    // Another user cannot mark Petugas's notification as read (403)
    $this->actingAs($ctx['penyewa'])
        ->post(route('notifications.read', $petugasNotif->id))
        ->assertForbidden();

    // Petugas can mark their own notification as read
    $this->actingAs($ctx['petugas'])
        ->post(route('notifications.read', $petugasNotif->id))
        ->assertRedirect();

    expect($ctx['petugas']->unreadNotifications()->count())->toBe(0);

    // Mark all read works cleanly for owner
    $ctx['penyewa']->notify(new SewaNotification('Judul 1', 'Pesan 1', 'sistem'));
    $ctx['penyewa']->notify(new SewaNotification('Judul 2', 'Pesan 2', 'sistem'));
    expect($ctx['penyewa']->unreadNotifications()->count())->toBe(2);

    $this->actingAs($ctx['penyewa'])
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($ctx['penyewa']->unreadNotifications()->count())->toBe(0);

    // WhatsApp helper normalizes Indonesian phone numbers & builds encoded wa.me URL
    $waService = app(WhatsappReminderService::class);
    expect($waService->normalizePhone('0812-3456-7890'))->toBe('6281234567890');
    expect($waService->normalizePhone('+62 812 3456 7890'))->toBe('6281234567890');
    expect($waService->normalizePhone('81234567890'))->toBe('6281234567890');
    expect($waService->normalizePhone(''))->toBeNull();

    $url = $waService->buildReminderUrl($penyewaan);
    expect($url)->not->toBeNull();
    expect($url)->toStartWith('https://wa.me/6281234567890?text=');

    $decodedMessage = rawurldecode((string) parse_url((string) $url, PHP_URL_QUERY));
    expect($decodedMessage)
        ->toContain($penyewaan->kode_transaksi)
        ->toContain('Sony Alpha A7 IV')
        ->toContain($ctx['penyewa']->name);
});
