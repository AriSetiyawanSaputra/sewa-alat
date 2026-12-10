<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('public homepage is accessible without login and renders real catalog, categories, and stats', function () {
    $cam = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 2,
    ]);

    $aud = Kategori::query()->create([
        'kode_kategori' => 'AUD',
        'nama_kategori' => 'Audio & Sound System',
        'kode_warna' => '#16A34A',
        'last_sequence' => 1,
    ]);

    $barangCam = Barang::query()->create([
        'id_kategori' => $cam->id_kategori,
        'nama_barang' => 'Sony Alpha A7 IV',
        'merk_model' => 'Sony ILCE-7M4',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 350000,
        'denda_per_hari' => 100000,
        'stok_total' => 2,
        'stok_tersedia' => 1,
    ]);

    $barangAud = Barang::query()->create([
        'id_kategori' => $aud->id_kategori,
        'nama_barang' => 'Speaker Yamaha DBR12',
        'merk_model' => 'Yamaha DBR12',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 175000,
        'denda_per_hari' => 50000,
        'stok_total' => 1,
        'stok_tersedia' => 1,
    ]);

    UnitBarang::query()->create([
        'id_barang' => $barangCam->id_barang,
        'kode_aset' => 'CAM-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);
    UnitBarang::query()->create([
        'id_barang' => $barangCam->id_barang,
        'kode_aset' => 'CAM-0002',
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'rusak',
        'kondisi_fisik' => 'rusak berat',
    ]);
    UnitBarang::query()->create([
        'id_barang' => $barangAud->id_barang,
        'kode_aset' => 'AUD-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('kategoris', 2)
            ->has('barangs.data', 2)
            ->where('stats.totalJenisAlat', 2)
            ->where('stats.totalUnitTersedia', 2)
            ->where('stats.totalKategori', 2)
        );
});

test('public catalog filters accurately by search query and kategori_id', function () {
    $cam = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 0,
    ]);

    $tls = Kategori::query()->create([
        'kode_kategori' => 'TLS',
        'nama_kategori' => 'Perkakas & Mesin',
        'kode_warna' => '#EA580C',
        'last_sequence' => 0,
    ]);

    Barang::query()->create([
        'id_kategori' => $cam->id_kategori,
        'nama_barang' => 'Sony Alpha A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 350000,
        'denda_per_hari' => 100000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
    ]);

    Barang::query()->create([
        'id_kategori' => $tls->id_kategori,
        'nama_barang' => 'Mesin Bor Bosch GBH',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 85000,
        'denda_per_hari' => 25000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
    ]);

    // Filter by kategori_id
    $this->get(route('home', ['kategori_id' => $tls->id_kategori]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('barangs.data', 1)
            ->where('barangs.data.0.nama_barang', 'Mesin Bor Bosch GBH')
        );

    // Filter by search keyword
    $this->get(route('home', ['search' => 'Sony']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('barangs.data', 1)
            ->where('barangs.data.0.nama_barang', 'Sony Alpha A7 IV')
        );

    // Filter by category code via search
    $this->get(route('home', ['search' => 'TLS']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('barangs.data', 1)
            ->where('barangs.data.0.nama_barang', 'Mesin Bor Bosch GBH')
        );
});

test('login page respects demo_mode config and authenticates all three seeded demo accounts', function (string $email, string $expectedDashboard) {
    $this->seed(UserSeeder::class);

    config(['app.demo_mode' => true]);
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('demoMode', true)
        );

    config(['app.demo_mode' => false]);
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('demoMode', false)
        );

    $this->post(route('login.store'), [
        'email' => $email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($expectedDashboard)
        );
})->with([
    'admin demo' => ['admin@sewaalat.test', 'Admin/Dashboard'],
    'petugas demo' => ['petugas@sewaalat.test', 'Petugas/Dashboard'],
    'penyewa demo' => ['penyewa@sewaalat.test', 'Penyewa/Dashboard'],
]);

test('public catalog, penyewa catalog, and penyewa dashboard expose foto_url prop cleanly', function () {
    Storage::fake('public');

    $penyewa = User::factory()->penyewa()->create();
    $cam = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 0,
    ]);

    Storage::disk('public')->put('barang/seed-sony-a7.jpg', 'fake-image-bytes');

    $barangWithPhoto = Barang::query()->create([
        'id_kategori' => $cam->id_kategori,
        'nama_barang' => 'Alpha Camera With Photo',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 350000,
        'denda_per_hari' => 100000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
        'foto' => 'barang/seed-sony-a7.jpg',
    ]);

    $barangWithoutPhoto = Barang::query()->create([
        'id_kategori' => $cam->id_kategori,
        'nama_barang' => 'Beta Camera Without Photo',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 200000,
        'denda_per_hari' => 50000,
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'foto' => null,
    ]);

    $expectedUrl = Storage::disk('public')->url($barangWithPhoto->foto);

    // Public catalog (GET /)
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('barangs.data', 2)
            ->where('barangs.data.0.nama_barang', $barangWithPhoto->nama_barang)
            ->where('barangs.data.0.foto_url', $expectedUrl)
            ->where('barangs.data.1.nama_barang', $barangWithoutPhoto->nama_barang)
            ->where('barangs.data.1.foto_url', null)
        );

    // Penyewa catalog (GET /penyewa/katalog)
    $this->actingAs($penyewa)
        ->get(route('penyewa.katalog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Penyewa/Katalog/Index')
            ->has('barangs.data', 2)
            ->where('barangs.data.0.foto_url', $expectedUrl)
            ->where('barangs.data.1.foto_url', null)
        );

    // Penyewa dashboard (GET /dashboard)
    $this->actingAs($penyewa)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Penyewa/Dashboard')
            ->has('katalogPreview', 2)
            ->where('katalogPreview.0.foto_url', $expectedUrl)
            ->where('katalogPreview.1.foto_url', null)
        );
});
