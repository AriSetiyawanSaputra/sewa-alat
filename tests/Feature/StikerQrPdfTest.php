<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\QrCodeGeneratorService;

test('admin can open cetak stiker page and filter units', function () {
    $admin = User::factory()->admin()->create();

    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 1,
    ]);

    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Sony A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 350000,
        'denda_per_hari' => 100000,
        'stok_total' => 1,
        'stok_tersedia' => 1,
    ]);

    UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.cetak-stiker.index', [
            'id_kategori' => $kategori->id_kategori,
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
        ]))
        ->assertOk();
});

test('pdf export generates valid PDF for all three sticker sizes in stream and download modes', function (string $ukuran, string $mode) {
    $admin = User::factory()->admin()->create();

    $kategoriCam = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 1,
    ]);

    $kategoriAud = Kategori::query()->create([
        'kode_kategori' => 'AUD',
        'nama_kategori' => 'Audio & Sound System',
        'kode_warna' => '#16A34A',
        'last_sequence' => 1,
    ]);

    $barangCam = Barang::query()->create([
        'id_kategori' => $kategoriCam->id_kategori,
        'nama_barang' => 'Sony Alpha A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 350000,
        'denda_per_hari' => 100000,
        'stok_total' => 1,
        'stok_tersedia' => 1,
    ]);

    $barangAud = Barang::query()->create([
        'id_kategori' => $kategoriAud->id_kategori,
        'nama_barang' => 'Kabel XLR Neutrik 10m',
        'tipe_pelabelan' => 'bendera',
        'tarif_sewa_harian' => 25000,
        'denda_per_hari' => 10000,
        'stok_total' => 1,
        'stok_tersedia' => 1,
    ]);

    $unit1 = UnitBarang::query()->create([
        'id_barang' => $barangCam->id_barang,
        'kode_aset' => 'CAM-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    $unit2 = UnitBarang::query()->create([
        'id_barang' => $barangAud->id_barang,
        'kode_aset' => 'AUD-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-B03',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    // Verify rendered Blade HTML contains required elements and dynamic hex colors
    $qrService = app(QrCodeGeneratorService::class);
    $html = view('pdf.stiker-qr', [
        'stickers' => [
            [
                'kode_aset' => $unit1->kode_aset,
                'nama_barang' => $barangCam->nama_barang,
                'kode_rak' => $unit1->kode_rak,
                'lokasi_gudang' => $unit1->lokasi_gudang,
                'kode_kategori' => 'CAM',
                'kode_warna' => '#2563EB',
                'qr_data_uri' => $qrService->generateBase64Svg($unit1->kode_aset),
            ],
        ],
        'ukuran' => $ukuran,
        'printedAt' => now()->format('d/m/Y H:i'),
    ])->render();

    expect($html)->toContain('SEWAALAT');
    expect($html)->toContain('CAM-0001');
    expect($html)->toContain('RAK-A01');
    expect($html)->toContain('background-color: #2563EB');
    expect($html)->toContain('data:image/svg+xml;base64,');
    expect($html)->toContain('margin: 5mm');

    // Verify real DomPDF HTTP response
    $response = $this->actingAs($admin)->get(route('admin.cetak-stiker.export', [
        'unit_ids' => [$unit1->id_unit, $unit2->id_unit],
        'ukuran' => $ukuran,
        'mode' => $mode,
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
    expect(str_starts_with((string) $response->getContent(), '%PDF-'))->toBeTrue();

    if ($mode === 'download') {
        expect((string) $response->headers->get('content-disposition'))->toContain('attachment');
    } else {
        expect((string) $response->headers->get('content-disposition'))->toContain('inline');
    }
})->with([
    '50x25 stream' => ['50x25', 'stream'],
    '30x15 stream' => ['30x15', 'stream'],
    '20x50 download' => ['20x50', 'download'],
]);

test('pdf export validates unit_ids and ukuran and blocks non-admin users', function () {
    $admin = User::factory()->admin()->create();
    $penyewa = User::factory()->penyewa()->create();

    $this->actingAs($admin)
        ->get(route('admin.cetak-stiker.export', ['ukuran' => '99x99']))
        ->assertSessionHasErrors(['unit_ids', 'ukuran']);

    $this->actingAs($penyewa)
        ->get(route('admin.cetak-stiker.index'))
        ->assertForbidden();
});
