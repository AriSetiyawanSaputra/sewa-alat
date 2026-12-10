<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('admin can perform CRUD and toggle active status on users', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas-baru@sewaalat.test',
            'nik_identitas' => '3171000000001234',
            'password' => 'password123',
            'role' => 'petugas',
            'no_hp' => '081234560000',
            'alamat' => 'Jl. Gudang No. 1',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $created = User::query()->where('email', 'petugas-baru@sewaalat.test')->firstOrFail();
    expect($created->role)->toBe('petugas');
    expect($created->nik_identitas)->toBe('3171000000001234');

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $created))
        ->assertRedirect(route('admin.users.index'));

    expect($created->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $created), [
            'name' => 'Petugas Diubah',
            'email' => 'petugas-baru@sewaalat.test',
            'nik_identitas' => '3171000000001234',
            'role' => 'penyewa',
            'no_hp' => '081234560099',
            'alamat' => 'Jl. Baru No. 2',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($created->refresh()->name)->toBe('Petugas Diubah');
    expect($created->role)->toBe('penyewa');
    expect($created->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $created))
        ->assertRedirect(route('admin.users.index'));

    expect(User::query()->find($created->id))->toBeNull();
});

test('admin cannot deactivate or delete own account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $admin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error');

    expect($admin->refresh()->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertForbidden();
});

test('admin can CRUD kategori with hex color validation', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.kategori.store'), [
            'kode_kategori' => 'LGT',
            'nama_kategori' => 'Lighting Studio',
            'kode_warna' => 'invalid-color',
        ])
        ->assertSessionHasErrors('kode_warna');

    $this->actingAs($admin)
        ->post(route('admin.kategori.store'), [
            'kode_kategori' => 'lgt',
            'nama_kategori' => 'Lighting Studio',
            'kode_warna' => '#f59e0b',
        ])
        ->assertRedirect(route('admin.kategori.index'))
        ->assertSessionHas('success');

    $kategori = Kategori::query()->where('kode_kategori', 'LGT')->firstOrFail();
    expect($kategori->kode_warna)->toBe('#F59E0B');
    expect($kategori->last_sequence)->toBe(0);

    $this->actingAs($admin)
        ->put(route('admin.kategori.update', $kategori), [
            'kode_kategori' => 'LGT',
            'nama_kategori' => 'Lighting & Rigging',
            'kode_warna' => '#DC2626',
        ])
        ->assertRedirect(route('admin.kategori.index'));

    expect($kategori->refresh()->nama_kategori)->toBe('Lighting & Rigging');
    expect($kategori->kode_warna)->toBe('#DC2626');

    $this->actingAs($admin)
        ->delete(route('admin.kategori.destroy', $kategori))
        ->assertRedirect(route('admin.kategori.index'));

    expect(Kategori::query()->find($kategori->id_kategori))->toBeNull();
});

test('admin can CRUD barang and boks stock is validated', function () {
    $admin = User::factory()->admin()->create();
    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 0,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Baterai Pack',
            'tipe_pelabelan' => 'boks',
            'tarif_sewa_harian' => 15000,
            'denda_per_hari' => 5000,
            'stok_total' => 5,
            'stok_tersedia' => 10,
        ])
        ->assertSessionHasErrors('stok_tersedia');

    $this->actingAs($admin)
        ->post(route('admin.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sony FX3 Cinema Line',
            'barcode_pabrik' => '4548736123456',
            'merk_model' => 'Sony ILME-FX3',
            'tipe_pelabelan' => 'unit',
            'tarif_sewa_harian' => 450000,
            'denda_per_hari' => 125000,
            'deskripsi' => 'Kamera sinema full-frame',
        ])
        ->assertRedirect(route('admin.barang.index'))
        ->assertSessionHas('success');

    $barang = Barang::query()->where('nama_barang', 'Sony FX3 Cinema Line')->firstOrFail();
    expect($barang->tarif_sewa_harian)->toBe('450000.00');
    expect($barang->denda_per_hari)->toBe('125000.00');
    expect($barang->stok_total)->toBe(0);
    expect($barang->stok_tersedia)->toBe(0);

    // Deleting kategori that still has barang must be prevented gracefully
    $this->actingAs($admin)
        ->delete(route('admin.kategori.destroy', $kategori))
        ->assertRedirect(route('admin.kategori.index'))
        ->assertSessionHas('error');

    expect(Kategori::query()->find($kategori->id_kategori))->not->toBeNull();
});

test('admin can upload, replace, remove, and validate barang product photos', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#059669',
        'last_sequence' => 0,
    ]);

    // 1. Reject non-image file
    $invalidFile = UploadedFile::fake()->create('spec.pdf', 100, 'application/pdf');
    $this->actingAs($admin)
        ->post(route('admin.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sony A7C II',
            'tipe_pelabelan' => 'unit',
            'tarif_sewa_harian' => 250000,
            'denda_per_hari' => 50000,
            'foto' => $invalidFile,
        ])
        ->assertSessionHasErrors('foto');

    // 2. Reject image exceeding 2MB (2048 KB)
    $oversizedFile = UploadedFile::fake()->image('huge.jpg')->size(2500);
    $this->actingAs($admin)
        ->post(route('admin.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sony A7C II',
            'tipe_pelabelan' => 'unit',
            'tarif_sewa_harian' => 250000,
            'denda_per_hari' => 50000,
            'foto' => $oversizedFile,
        ])
        ->assertSessionHasErrors('foto');

    // 3. Create barang with valid product photo
    $initialPhoto = UploadedFile::fake()->image('sony-a7c.jpg', 800, 600);
    $this->actingAs($admin)
        ->post(route('admin.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sony A7C II',
            'merk_model' => 'Sony ILCE-7CM2',
            'tipe_pelabelan' => 'unit',
            'tarif_sewa_harian' => 250000,
            'denda_per_hari' => 50000,
            'deskripsi' => 'Kamera full-frame ringkas',
            'foto' => $initialPhoto,
        ])
        ->assertRedirect(route('admin.barang.index'))
        ->assertSessionHas('success');

    $barang = Barang::query()->where('nama_barang', 'Sony A7C II')->firstOrFail();
    $oldPath = $barang->foto;
    expect($oldPath)->not->toBeNull();
    expect($oldPath)->toStartWith('barang/');
    expect($barang->foto_url)->not->toBeNull();
    Storage::disk('public')->assertExists($oldPath);

    // 4. Replace photo via multipart POST with _method=put -> stores new photo & deletes old photo
    $replacementPhoto = UploadedFile::fake()->image('sony-a7c-v2.webp', 800, 600);
    $this->actingAs($admin)
        ->post(route('admin.barang.update', $barang), [
            '_method' => 'put',
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sony A7C II Updated',
            'merk_model' => 'Sony ILCE-7CM2',
            'tipe_pelabelan' => 'unit',
            'tarif_sewa_harian' => 275000,
            'denda_per_hari' => 55000,
            'foto' => $replacementPhoto,
        ])
        ->assertRedirect(route('admin.barang.index'))
        ->assertSessionHas('success');

    $barang->refresh();
    $replacedPath = $barang->foto;
    expect($replacedPath)->not->toBeNull();
    expect($replacedPath)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($replacedPath);

    // 5. Remove photo explicitly using hapus_foto=true without replacing
    $this->actingAs($admin)
        ->post(route('admin.barang.update', $barang), [
            '_method' => 'put',
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sony A7C II Updated',
            'tipe_pelabelan' => 'unit',
            'tarif_sewa_harian' => 275000,
            'denda_per_hari' => 55000,
            'hapus_foto' => true,
        ])
        ->assertRedirect(route('admin.barang.index'));

    $barang->refresh();
    expect($barang->foto)->toBeNull();
    expect($barang->foto_url)->toBeNull();
    Storage::disk('public')->assertMissing($replacedPath);

    // 6. Re-upload photo then delete barang -> stored file is cleaned up
    $finalPhoto = UploadedFile::fake()->image('sony-final.png', 600, 450);
    $this->actingAs($admin)
        ->post(route('admin.barang.update', $barang), [
            '_method' => 'put',
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sony A7C II Final',
            'tipe_pelabelan' => 'unit',
            'tarif_sewa_harian' => 275000,
            'denda_per_hari' => 55000,
            'foto' => $finalPhoto,
        ])
        ->assertRedirect(route('admin.barang.index'));

    $barang->refresh();
    $finalPath = $barang->foto;
    expect($finalPath)->not->toBeNull();
    Storage::disk('public')->assertExists($finalPath);

    $this->actingAs($admin)
        ->delete(route('admin.barang.destroy', $barang))
        ->assertRedirect(route('admin.barang.index'));

    Storage::disk('public')->assertMissing($finalPath);
});

test('unit barang auto-generates monotonic kode_aset, stores foto_awal, syncs stock, and preserves sequence on soft delete', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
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
        'tarif_sewa_harian' => 350000,
        'denda_per_hari' => 100000,
        'stok_total' => 0,
        'stok_tersedia' => 0,
    ]);

    // 1. Register unit 1 with valid image upload
    $photo = UploadedFile::fake()->image('cam-0001.jpg', 400, 400);

    $this->actingAs($admin)
        ->post(route('admin.unit-barang.store'), [
            'id_barang' => $barang->id_barang,
            'nomor_seri' => 'SN-001',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
            'foto_awal' => $photo,
        ])
        ->assertRedirect(route('admin.unit-barang.index'))
        ->assertSessionHas('success');

    $unit1 = UnitBarang::query()->where('kode_aset', 'CAM-0001')->firstOrFail();
    expect($unit1->foto_awal)->not->toBeNull();
    Storage::disk('public')->assertExists($unit1->foto_awal);

    $barang->refresh();
    expect($barang->stok_total)->toBe(1);
    expect($barang->stok_tersedia)->toBe(1);

    // 2. Register unit 2 in rusak status -> stok_total=2, stok_tersedia=1
    $this->actingAs($admin)
        ->post(route('admin.unit-barang.store'), [
            'id_barang' => $barang->id_barang,
            'nomor_seri' => 'SN-002',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A01',
            'status_unit' => 'rusak',
            'kondisi_fisik' => 'rusak berat',
        ])
        ->assertRedirect(route('admin.unit-barang.index'));

    $unit2 = UnitBarang::query()->where('kode_aset', 'CAM-0002')->firstOrFail();
    $barang->refresh();
    expect($barang->stok_total)->toBe(2);
    expect($barang->stok_tersedia)->toBe(1);

    // 3. Update unit 2 to tersedia -> stok_tersedia becomes 2
    $this->actingAs($admin)
        ->put(route('admin.unit-barang.update', $unit2), [
            'nomor_seri' => 'SN-002',
            'lokasi_gudang' => 'Cabang Selatan',
            'kode_rak' => 'ZONA-B1',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ])
        ->assertRedirect(route('admin.unit-barang.index'));

    expect($barang->refresh()->stok_tersedia)->toBe(2);

    // 4. Soft-delete unit 1 -> stok_total=1, stok_tersedia=1, sequence stays 2
    $this->actingAs($admin)
        ->delete(route('admin.unit-barang.destroy', $unit1))
        ->assertRedirect(route('admin.unit-barang.index'));

    expect(UnitBarang::withTrashed()->find($unit1->id_unit)?->deleted_at)->not->toBeNull();
    $barang->refresh();
    expect($barang->stok_total)->toBe(1);
    expect($barang->stok_tersedia)->toBe(1);
    expect($kategori->refresh()->last_sequence)->toBe(2);

    // 5. Next registered unit must get CAM-0003 (monotonic, never reuses CAM-0001)
    $this->actingAs($admin)
        ->post(route('admin.unit-barang.store'), [
            'id_barang' => $barang->id_barang,
            'nomor_seri' => 'SN-003',
            'lokasi_gudang' => 'Gudang Utama',
            'kode_rak' => 'RAK-A02',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
        ])
        ->assertRedirect(route('admin.unit-barang.index'));

    expect(UnitBarang::query()->where('kode_aset', 'CAM-0003')->exists())->toBeTrue();
    expect($kategori->refresh()->last_sequence)->toBe(3);
    expect($barang->refresh()->stok_total)->toBe(2);
    expect($barang->stok_tersedia)->toBe(2);

    // 6. Reject non-image upload
    $invalidFile = UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf');
    $this->actingAs($admin)
        ->post(route('admin.unit-barang.store'), [
            'id_barang' => $barang->id_barang,
            'lokasi_gudang' => 'Gudang Utama',
            'status_unit' => 'tersedia',
            'kondisi_fisik' => 'baik',
            'foto_awal' => $invalidFile,
        ])
        ->assertSessionHasErrors('foto_awal');
});

test('admin unit barang index exposes parent barang foto_url alongside unit foto_awal_url', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $kategori = Kategori::query()->create([
        'kode_kategori' => 'CAM',
        'nama_kategori' => 'Kamera & Lensa',
        'kode_warna' => '#2563EB',
        'last_sequence' => 1,
    ]);

    Storage::disk('public')->put('barang/seed-sony-a7-iv.jpg', 'fake-image');
    $barang = Barang::query()->create([
        'id_kategori' => $kategori->id_kategori,
        'nama_barang' => 'Sony Alpha A7 IV',
        'tipe_pelabelan' => 'unit',
        'tarif_sewa_harian' => 350000,
        'denda_per_hari' => 100000,
        'stok_total' => 1,
        'stok_tersedia' => 1,
        'foto' => 'barang/seed-sony-a7-iv.jpg',
    ]);

    UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
        'foto_awal' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.unit-barang.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/UnitBarang/Index')
            ->has('units.data', 1)
            ->where('units.data.0.kode_aset', 'CAM-0001')
            ->where('units.data.0.foto_awal_url', null)
            ->where('units.data.0.barang.foto_url', Storage::disk('public')->url('barang/seed-sony-a7-iv.jpg'))
            ->where('barangs.0.foto_url', Storage::disk('public')->url('barang/seed-sony-a7-iv.jpg'))
        );
});

test('non-admin users cannot access admin master data CRUD endpoints', function () {
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create();

    foreach ([$petugas, $penyewa] as $user) {
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.kategori.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.barang.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.unit-barang.index'))->assertForbidden();
    }
});
