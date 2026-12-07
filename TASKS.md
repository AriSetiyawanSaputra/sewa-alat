# TASKS.md — Daftar Tugas Pengembangan **SewaAlat**

Dokumen ini adalah panduan eksekusi berurutan bagi AI Coding Agent dan Developer untuk membangun aplikasi **SewaAlat** berdasarkan `PRD.md` dan aturan teknis di `AGENTS.md`.

> **Aturan Eksekusi:** Kerjakan **maksimal satu fase atau satu sub-tugas** per iterasi. Lakukan verifikasi (`php artisan migrate`, `php artisan route:list`, atau `npm run build`) sebelum mengubah status `[ ]` menjadi `[x]`.

---

## Progress Tracker

| Fase | Nama Fase | Status | Progres |
| :--- | :--- | :--- | :---: |
| **Fase 1** | Database Migrations, Models, Relationships, & Seeders | `Done` | `100%` |
| **Fase 2** | Authentication, RBAC Middleware, & Role-Based Layouts | `Done` | `100%` |
| **Fase 3** | Master Data & Manajemen Unit Aset Tiga Lapis | `Done` | `100%` |
| **Fase 4** | Generator QR Code & Cetak Stiker PDF | `Done` | `100%` |
| **Fase 5** | Transaksi Penyewaan & Pengembalian dengan Kamera Scan QR | `Done` | `100%` |
| **Fase 6** | Modul Stock Opname Gudang & Laporan PDF | `Done` | `100%` |
| **Fase 7** | Pengujian Edge Cases, Seed Ulang, & Finalisasi Build | `Done` | `100%` |

---

## Fase 1: Database Migrations, Models, Relationships, & Seeders

### 1.1 Migrations (`database/migrations/`)
- [x] Perbarui migration `users` (atau buat migration baru `add_sewaalat_fields_to_users_table.php`) untuk menambahkan kolom `nik_identitas` (`VARCHAR(30)`, unique, nullable), `role` (`ENUM('admin','petugas','penyewa')`, default `'penyewa'`), `no_hp` (`VARCHAR(20)`, nullable), `alamat` (`TEXT`, nullable), dan `is_active` (`BOOLEAN`, default `true`).
- [x] Buat migration `create_kategori_table.php` dengan kolom `id_kategori`, `kode_kategori` (unique), `nama_kategori`, `kode_warna` (`VARCHAR(7)`, default `'#2563EB'`), `last_sequence` (`INT UNSIGNED`, default `0`), dan timestamps.
- [x] Buat migration `create_barang_table.php` dengan kolom `id_barang`, `id_kategori` (FK restrict), `nama_barang`, `barcode_pabrik` (index, nullable), `merk_model`, `tipe_pelabelan` (`ENUM('unit','boks','bendera')`), `tarif_sewa_harian` (`DECIMAL(12,2)`), `denda_per_hari` (`DECIMAL(12,2)`), `stok_total`, `stok_tersedia`, `deskripsi`, dan timestamps.
- [x] Buat migration `create_unit_barang_table.php` dengan kolom `id_unit`, `id_barang` (FK cascade), `kode_aset` (unique), `nomor_seri` (index, nullable), `lokasi_gudang`, `kode_rak` (nullable), `status_unit` (`ENUM('tersedia','dipinjam','rusak','hilang')`), `kondisi_fisik` (`ENUM('baik','rusak ringan','rusak berat')`), `foto_awal` (nullable), `softDeletes()`, dan timestamps.
- [x] Buat migration `create_penyewaan_table.php` dengan kolom `id_penyewaan`, `kode_transaksi` (unique), `id_penyewa` (FK), `id_petugas` (FK nullable), `id_barang` (FK), `jumlah_sewa`, `tgl_sewa`, `tgl_kembali_rencana`, `durasi_hari`, `total_biaya_sewa` (`DECIMAL(12,2)`), `status_pembayaran` (`ENUM('belum_bayar','lunas')`), `status` (`ENUM('menunggu','disetujui','dikembalikan','ditolak')`), `keperluan`, `catatan_penolakan` (nullable), dan timestamps.
- [x] Buat migration `create_penyewaan_unit_table.php` dengan kolom `id`, `id_penyewaan` (FK cascade), `id_unit` (FK restrict), `kondisi_keluar`, `kondisi_kembali` (nullable), `catatan_unit` (nullable), dan timestamps.
- [x] Buat migration `create_pengembalian_table.php` dengan kolom `id_pengembalian`, `id_penyewaan` (unique FK restrict), `id_petugas` (FK restrict), `tgl_kembali`, `hari_terlambat`, `total_denda` (`DECIMAL(12,2)`), `status_denda` (`ENUM('tidak_ada','belum_lunas','lunas')`), `catatan_pengembalian` (nullable), dan timestamps.
- [x] Buat migration `create_log_aktivitas_table.php` dengan kolom `id_log`, `id_user` (FK set null, nullable), `aksi`, `tabel_terkait`, `id_referensi`, `deskripsi`, `ip_address` (nullable), dan `created_at`.
- [x] Buat migration `create_stock_opname_table.php` dan `create_stock_opname_detail_table.php` sesuai skema di `PRD.md`.

### 1.2 Eloquent Models & Relationships (`app/Models/`)
- [x] Perbarui `app/Models/User.php` dengan `$fillable` (`nik_identitas`, `role`, `no_hp`, `alamat`, `is_active`), casts, helper role (`isAdmin()`, `isPetugas()`, `isPenyewa()`), serta relasi `penyewaan()`.
- [x] Buat model `app/Models/Kategori.php` (`$primaryKey = 'id_kategori'`, relasi `hasMany(Barang::class)`).
- [x] Buat model `app/Models/Barang.php` (`$primaryKey = 'id_barang'`, casts desimal, relasi `belongsTo(Kategori::class)` dan `hasMany(UnitBarang::class)`).
- [x] Buat model `app/Models/UnitBarang.php` (`$primaryKey = 'id_unit'`, trait `SoftDeletes`, relasi `belongsTo(Barang::class)` dan `hasMany(PenyewaanUnit::class)`).
- [x] Buat model `app/Models/Penyewaan.php` (`$primaryKey = 'id_penyewaan'`, relasi `penyewa()`, `petugas()`, `barang()`, `units()`, `pengembalian()`).
- [x] Buat model `app/Models/PenyewaanUnit.php` (relasi `penyewaan()` dan `unit()`).
- [x] Buat model `app/Models/Pengembalian.php` (`$primaryKey = 'id_pengembalian'`, relasi `penyewaan()` dan `petugas()`).
- [x] Buat model `app/Models/LogAktivitas.php` (`$primaryKey = 'id_log'`, `$timestamps = false`, relasi `user()`).
- [x] Buat model `app/Models/StockOpname.php` dan `app/Models/StockOpnameDetail.php` beserta relasinya.

### 1.3 Seeders & Verifikasi (`database/seeders/`)
- [x] Buat `database/seeders/UserSeeder.php` untuk akun demo: Admin (`admin@sewaalat.test`), Petugas (`petugas@sewaalat.test`), dan Penyewa (`penyewa@sewaalat.test`).
- [x] Buat `database/seeders/KategoriSeeder.php` untuk 5 kategori awal: `CAM` (Kamera & Lensa, `#2563EB`), `AUD` (Audio & Sound System, `#16A34A`), `TLS` (Perkakas & Mesin, `#EA580C`), `OUT` (Perlengkapan Outdoor, `#9333EA`), dan `IT` (Laptop & Jaringan, `#0284C7`).
- [x] Buat `database/seeders/BarangUnitSeeder.php` untuk mengisi sampel katalog barang (tarif sewa harian & denda) beserta beberapa unit fisik dengan `kode_aset` valid dan sinkronisasi `stok_total`/`stok_tersedia`.
- [x] Daftarkan seluruh seeder di `database/seeders/DatabaseSeeder.php` dan jalankan `php artisan migrate:fresh --seed` untuk verifikasi.

---

## Fase 2: Authentication, RBAC Middleware, & Role-Based Layouts

### 2.1 Autentikasi & RBAC Middleware
- [x] Perbarui alur registrasi dan profil bawaan Laravel 12 Vue Starter Kit untuk menerima dan menyimpan `nik_identitas`, `no_hp`, dan `alamat` (tanpa mengubah struktur guard/auth bawaan).
- [x] Buat middleware `app/Http/Middleware/RoleMiddleware.php` dan daftarkan alias `'role'` di `bootstrap/app.php` untuk mendukung proteksi `role:admin`, `role:petugas`, dan `role:penyewa`.
- [x] Perbarui `app/Http/Middleware/HandleInertiaRequests.php` agar membagikan `auth.user` (termasuk `role` dan `is_active`) serta `flash.success` dan `flash.error` ke semua halaman Vue.
- [x] Buat `app/Http/Controllers/DashboardController.php` yang menampilkan ringkasan KPI dinamis sesuai peran pengguna (`admin`, `petugas`, `penyewa`).

### 2.2 Frontend Utilities & Role-Based Layouts (`resources/js/`)
- [x] Buat helper terpusat `resources/js/utils/format.ts` untuk format Rupiah (`formatRupiah`) dan format tanggal Indonesia (`formatTanggal`).
- [x] Buat komponen notifikasi `resources/js/components/FlashToast.vue` untuk menampilkan `flash.success` dan `flash.error` secara otomatis.
- [x] Perbarui navigasi/sidebar pada layout Desktop (`Admin` & `Penyewa`) agar menampilkan menu sesuai hak akses peran di `PRD.md`.
- [x] Buat layout Mobile-First khusus Petugas `resources/js/layouts/PetugasMobileLayout.vue` dengan *bottom navigation bar* (Antrean, Scan QR, Pengembalian, Opname) yang mudah dijangkau ibu jari.
- [x] Jalankan `npm run build` untuk memastikan tidak ada error kompilasi.

---

## Fase 3: Master Data & Manajemen Unit Aset Tiga Lapis

### 3.1 Service & Form Requests
- [x] Buat `app/Services/AssetCodeGeneratorService.php` dengan `DB::transaction()` dan `Kategori::lockForUpdate()` untuk menaikkan `last_sequence` secara monotonik dan menghasilkan `kode_aset` format `[KODE_KATEGORI]-[4 DIGIT]`.
- [x] Buat Form Requests di `app/Http/Requests/`: `StoreUserRequest`, `UpdateUserRequest`, `StoreKategoriRequest`, `UpdateKategoriRequest` (validasi Hex `regex:/^#[0-9A-Fa-f]{6}$/`), `StoreBarangRequest`, `UpdateBarangRequest`, `StoreUnitBarangRequest`, dan `UpdateUnitBarangRequest`.

### 3.2 Controllers & Routes (`role:admin`)
- [x] Buat `app/Http/Controllers/Admin/UserController.php` (CRUD pengguna, verifikasi `nik_identitas`, toggle `is_active`).
- [x] Buat `app/Http/Controllers/Admin/KategoriController.php` (CRUD kategori dinamis + `kode_warna`).
- [x] Buat `app/Http/Controllers/Admin/BarangController.php` (CRUD katalog barang, `barcode_pabrik`, `tipe_pelabelan`, `tarif_sewa_harian`, `denda_per_hari`).
- [x] Buat `app/Http/Controllers/Admin/UnitBarangController.php` (registrasi unit fisik menggunakan `AssetCodeGeneratorService`, upload `foto_awal` ke disk `public`, filter `lokasi_gudang` & `kode_rak`, update status/kondisi, `SoftDeletes`, serta sinkronisasi otomatis `barang.stok_total` dan `barang.stok_tersedia`).
- [x] Jalankan `php artisan storage:link` dan daftarkan seluruh route Admin di `routes/web.php`.

### 3.3 Halaman Vue Admin (`resources/js/pages/Admin/`)
- [x] Buat halaman `Users/Index.vue` (tabel pengguna, modal tambah/edit, verifikasi identitas).
- [x] Buat halaman `Kategori/Index.vue` (tabel kategori dengan *color picker* Hex & preview badge warna).
- [x] Buat halaman `Barang/Index.vue` (tabel katalog barang dengan info tarif sewa harian, denda per hari, dan stok).
- [x] Buat halaman `UnitBarang/Index.vue` (daftar unit fisik, filter gudang/rak/status, modal registrasi unit baru + upload `foto_awal`, dan tombol hapus *soft delete*).
- [x] Verifikasi dengan `npm run build` dan uji CRUD dasar.

---

## Fase 4: Generator QR Code & Cetak Stiker PDF

### 4.1 Backend Generator & Template Blade PDF
- [x] Buat `app/Http/Controllers/Admin/StikerQrController.php` dengan method `index()` (filter unit berdasarkan kategori, `lokasi_gudang`, `kode_rak`) dan `exportPdf(Request $request)` untuk menghasilkan PDF via `barryvdh/laravel-dompdf`.
- [x] Buat template `resources/views/pdf/stiker-qr.blade.php` dengan satuan CSS absolut **`mm`** dan `@page { margin: 5mm; }` yang mendukung 3 ukuran: `50x25mm`, `30x15mm`, dan `20x50mm`.
- [x] Pastikan setiap stiker menampilkan header **`SEWAALAT`**, QR Code (`simplesoftwareio/simple-qrcode` berisi `kode_aset`), teks `kode_aset` (*Bold Monospace*), `nama_barang`, `kode_rak`, dan strip warna dinamis dari `kategori.kode_warna`.

### 4.2 Halaman Vue Cetak Stiker
- [x] Buat halaman `resources/js/pages/Admin/CetakStiker/Index.vue` dengan fitur *checkbox batch selection*, filter kategori/gudang/rak, pemilih ukuran label (`50x25mm`, `30x15mm`, `20x50mm`), dan tombol cetak/unduh PDF di tab baru.
- [x] Verifikasi hasil render PDF pada ketiga ukuran label dan jalankan `npm run build`.

---

## Fase 5: Transaksi Penyewaan & Pengembalian dengan Kamera Scan QR

### 5.1 Services, Observers, Policies, & Form Requests
- [x] Buat `app/Services/PenyewaanService.php`:
  - Validasi batas maksimal **3 transaksi aktif** (`menunggu`/`disetujui`) per penyewa.
  - Kalkulasi `durasi_hari` dan snapshot `total_biaya_sewa`.
  - Method `approve()` dengan `DB::transaction()` + `lockForUpdate()` pada `barang` & `unit_barang`, insert `penyewaan_unit`, ubah `status_unit = 'dipinjam'`, dan sinkronkan `barang.stok_tersedia`.
  - Method `reject()` dengan validasi wajib `catatan_penolakan`.
- [x] Buat `app/Services/PengembalianService.php`:
  - Proses pengembalian dengan `DB::transaction()` + `lockForUpdate()`.
  - Hitung `hari_terlambat = max(0, ...)` dan `total_denda = hari_terlambat * jumlah_sewa * denda_per_hari`.
  - Catat `kondisi_kembali` per unit; jika `rusak berat`, set `unit_barang.status_unit = 'rusak'` (tidak menambah `stok_tersedia`).
- [x] Buat Observers di `app/Observers/` (`PenyewaanObserver.php`, `PengembalianObserver.php`, `UnitBarangObserver.php`) untuk mencatat otomatis ke `log_aktivitas`, lalu daftarkan di `AppServiceProvider.php`.
- [x] Buat `app/Policies/PenyewaanPolicy.php` dan Form Requests (`StorePenyewaanRequest`, `ApprovePenyewaanRequest`, `RejectPenyewaanRequest`, `StorePengembalianRequest`).

### 5.2 Controllers & Routes (Penyewa & Petugas)
- [x] Buat `app/Http/Controllers/Penyewa/KatalogController.php` dan `PenyewaanController.php` (katalog tersedia, pengajuan sewa, riwayat tagihan & denda).
- [x] Buat `app/Http/Controllers/Petugas/AntreanPenyewaanController.php` (daftar antrean `menunggu`, verifikasi serah terima via QR, konfirmasi `status_pembayaran`).
- [x] Buat `app/Http/Controllers/Petugas/PengembalianController.php` (proses scan pengembalian, input kondisi fisik, konfirmasi pelunasan denda).
- [x] Buat endpoint API/JSON `GET /petugas/unit-lookup/{kode_aset}` untuk validasi instan hasil scan QR Code.

### 5.3 Komponen QR Scanner & Halaman Vue
- [x] Buat komponen reusable `resources/js/components/QrScanner.vue` berbasis `html5-qrcode` dengan:
  - Feedback bunyi *beep* (Web Audio API) & getar (`navigator.vibrate(100)`).
  - Tombol toggle flash/kamera dan cleanup `onBeforeUnmount`.
  - **Input Manual Fallback** untuk mengetik `kode_aset` saat stiker rusak/kotor.
- [x] Buat halaman Penyewa: `resources/js/pages/Penyewa/Katalog/Index.vue`, `Penyewaan/Create.vue` (dengan kalkulator estimasi biaya real-time), dan `Penyewaan/Index.vue`.
- [x] Buat halaman Petugas (Mobile-First): `resources/js/pages/Petugas/Antrean/Index.vue`, `Antrean/Show.vue` (scan QR serah terima + toggle pembayaran), `Pengembalian/Index.vue`, `Pengembalian/Process.vue` (scan QR kembali + form kondisi & denda), dan `Scanner/QuickScan.vue`.
- [x] Jalankan `npm run build` dan uji alur transaksi *end-to-end*.

---

## Fase 6: Modul Stock Opname Gudang & Laporan PDF

### 6.1 Stock Opname Service & Controller
- [x] Buat `app/Services/StockOpnameService.php` untuk memulai sesi per `lokasi_gudang`, memproses batch hasil scan (`cocok`, `salah_lokasi`), dan menandai unit tak terpindai (selain yang sedang `dipinjam`) sebagai `hilang` saat sesi ditutup (`selesai`).
- [x] Buat `app/Http/Controllers/Petugas/StockOpnameController.php` (mulai sesi, simpan hasil scan, selesaikan sesi, ekspor Berita Acara PDF).

### 6.2 Audit Log & Laporan Keuangan/Aset PDF
- [x] Buat `app/Http/Controllers/Admin/LogAktivitasController.php` dengan filter berdasarkan aksi, tabel terkait, pengguna, dan rentang tanggal.
- [x] Buat `app/Http/Controllers/Admin/LaporanController.php` dan template Blade PDF di `resources/views/pdf/laporan/`:
  - `pendapatan-sewa.blade.php` (Laporan Transaksi & Pendapatan Sewa per Periode)
  - `denda.blade.php` (Laporan Denda Keterlambatan)
  - `inventaris-aset.blade.php` (Laporan Kondisi Aset per Gudang)
  - `berita-acara-opname.blade.php` (Berita Acara Stock Opname)

### 6.3 Halaman Vue Stock Opname, Audit Log, & Laporan
- [x] Buat halaman `resources/js/pages/Petugas/StockOpname/Index.vue` dan `Session.vue` (menggunakan `QrScanner.vue` dengan penyimpanan sementara di `localStorage` untuk antisipasi koneksi gudang terputus).
- [x] Buat halaman `resources/js/pages/Admin/LogAktivitas/Index.vue` dan `resources/js/pages/Admin/Laporan/Index.vue`.
- [x] Jalankan `npm run build` dan uji ekspor seluruh dokumen PDF.

---

## Fase 7: Pengujian Edge Cases, Seed Ulang, & Finalisasi Build

- [x] **Uji Kuota Penyewa:** Verifikasi penyewa dengan 3 transaksi aktif (`menunggu`/`disetujui`) ditolak saat mengajukan transaksi ke-4 (HTTP 422).
- [x] **Uji Stok & Concurrency:** Verifikasi `stok_tersedia` tidak pernah negatif dan pemindaian unit yang sudah berstatus `dipinjam` langsung ditolak oleh sistem.
- [x] **Uji Pengembalian Rusak Berat:** Verifikasi unit yang dikembalikan dengan kondisi `rusak berat` berubah status menjadi `rusak` dan tidak menambah `barang.stok_tersedia`.
- [x] **Uji Perhitungan Denda:** Verifikasi pengembalian lebih awal/tepat waktu menghasilkan `hari_terlambat = 0` & `total_denda = 0`, sedangkan keterlambatan menghitung sesuai `denda_per_hari`.
- [x] **Uji Soft Delete & Monotonic Sequence:** Verifikasi penghapusan `unit_barang` tidak merusak riwayat transaksi dan registrasi unit baru tetap melanjutkan nomor urut `last_sequence` tanpa mengulang kode lama.
- [x] **Uji Audit Trail:** Pastikan setiap aksi transaksi dan perubahan unit tercatat lengkap di halaman `/log-aktivitas`.
- [x] **Finalisasi:** Jalankan `php artisan migrate:fresh --seed`, `php artisan route:list`, dan `npm run build` untuk memastikan seluruh aplikasi bersih dari error dan siap digunakan.