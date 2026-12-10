# TASKS — Phase 2: Commercial-Ready & Portfolio Showcase (SewaAlat)

**Referensi Utama:** `PRD_PHASE2.md` & `AGENTS.md`  
**Standar UI:** Tema Biru & Putih Modern (`bg-slate-50`, `bg-white`, primer `blue-600`, warna semantik tetap terjaga)  
**Target Produksi:** Shared Hosting cPanel (PHP 8.3, `QUEUE_CONNECTION=sync`, tanpa `exec`/`proc_open`)

---

## Aturan Eksekusi Wajib (Berlaku untuk Semua Fase)
1. **Kerjakan berurutan** dari Fase 2A → 2B → 2C. Jangan lanjut ke fase berikutnya sebelum gerbang verifikasi (`php artisan test` + `npm run build`) lulus 100%.
2. **Zero Regression:** Fitur Fase 1 (QR Scanner, Cetak Stiker PDF, Struk 80mm/A5, RBAC 3 peran, log aktivitas) tidak boleh rusak.
3. **File Privat:** Foto KTP (KYC) dan Bukti Transfer wajib disimpan di disk `local` (`storage/app/private/...`) dan disajikan hanya melalui Controller terproteksi RBAC.
4. **Pure-PHP cPanel:** Dilarang menggunakan `exec()`, `shell_exec()`, `proc_open()`, atau `mysqldump`.

---

## PRE-FLIGHT — Persiapan Sebelum Kode Fase 2
- [x] **0.1 Sinkronisasi `AGENTS.md`:** Perbarui panduan Design System di `AGENTS.md` dari tema gelap/emerald ke tema **Biru & Putih Modern** (`blue-600`, `slate-50`, `white`) agar seluruh halaman baru Fase 2 konsisten.
- [ ] **0.2 Checkpoint Git:** Pastikan migrasi tema biru sudah di-commit bersih sebelum membuat migration Fase 2.

---

## FASE 2A — Inti Transaksi Komersial & Anti-Bentrok

### 2A.1. Database Migrations & Models
- [x] Buat migration tabel `settings` (`id`, `key` unique, `value` text nullable, `group`, `timestamps`) + Model `Setting` (dengan helper cache `Setting::getValue($key, $default)`).
- [x] Buat migration tabel `paket_bundling` & `paket_bundling_items` + Model & relasi ke `Barang`.
- [x] Buat migration tabel `penyewaan_items` (`penyewaan_id`, `barang_id`, `jumlah`, `tarif_harian_snapshot`, `subtotal`) + relasi pada Model `Penyewaan`.
- [x] Buat migration inkremental pada tabel `penyewaan` untuk menambah kolom: `metode_pembayaran`, `bukti_bayar_path`, `status_verifikasi_bayar`, `jenis_jaminan`, `nominal_deposit`, `status_deposit`, `denda_kerusakan`.
- [x] Pastikan migrasi aman dijalankan dengan `php artisan migrate --force` tanpa menghapus data existing.

### 2A.2. Halaman Pengaturan Toko Dinamis (Admin)
- [x] Buat `SettingService` & `Admin\SettingController` (halaman edit + update + upload Logo Toko & Gambar QRIS ke `public/settings/`).
- [x] Bagikan pengaturan publik (nama toko, logo, nomor WA, rekening, QRIS, batas kuota aktif) melalui `HandleInertiaRequests` agar dapat diakses seluruh halaman & template PDF.
- [x] Buat halaman Vue `Admin/Settings/Index.vue` bertema Biru & Putih Modern dengan tab: *Identitas Toko*, *Pembayaran & QRIS*, dan *Aturan Operasional & Footer Struk*.

### 2A.3. Date-Range Availability & Anti-Bentrok
- [x] Buat `AvailabilityService` untuk menghitung sisa unit tersedia pada rentang `tgl_mulai` s.d. `tgl_selesai` (memeriksa overlap transaksi berstatus `menunggu` dan `disetujui` pada `penyewaan_items`).
- [x] Terapkan `DB::transaction()` + `lockForUpdate()` pada proses checkout penyewa dan persetujuan petugas untuk mencegah *double booking*.
- [x] Buat endpoint API/JSON cek ketersediaan per barang & rentang tanggal (`GET /katalog/{barang}/ketersediaan`).
- [x] Tambahkan komponen **Date-Range Picker & Indikator Sisa Unit Real-Time** pada halaman detail barang & form pengajuan sewa.

### 2A.4. Keranjang Sewa Multi-Alat & Paket Bundling
- [x] Buat CRUD **Paket Bundling** di area Admin (`Admin\PaketBundlingController` + halaman Vue) serta tampilkan bagian *Paket Hemat* di Homepage & Katalog Penyewa.
- [x] Implementasikan **Keranjang Sewa** (bisa menampung banyak jenis barang + paket bundling) dengan checkout menjadi 1 transaksi `penyewaan` dan banyak baris `penyewaan_items`.
- [x] Perbarui pengecekan batas kuota aktif agar membaca nilai dinamis dari `settings` (default `3`).
- [x] Perbarui template PDF **Struk Thermal 80mm & Bukti A5** agar merinci seluruh daftar `penyewaan_items` dalam 1 transaksi beserta subtotalnya.

### 2A.5. Alur Pembayaran, Bukti Transfer Privat, & Jaminan/Deposit
- [x] Tambahkan pilihan metode bayar (`tunai`, `transfer`, `qris`) saat checkout, lengkap dengan tampilan nomor rekening / gambar QRIS toko dari `settings`.
- [x] Buat fitur unggah **Bukti Pembayaran** oleh penyewa (disimpan ke `storage/app/private/bukti_bayar/`).
- [x] Buat route privat terproteksi `GET /private-files/bukti-bayar/{penyewaan}` (hanya bisa diakses Admin, Petugas, atau Penyewa pemilik transaksi; selain itu `403 Forbidden`).
- [x] Tambahkan aksi **Verifikasi Pembayaran (Lunas)** / **Tolak Bukti** serta form pencatatan **Jaminan / Deposit** pada halaman Petugas & Admin.

### 2A.6. Seeder & Gerbang Verifikasi Fase 2A
- [x] Perbarui `DatabaseSeeder` dengan data default `settings`, 2 Paket Bundling, dan 1 transaksi multi-alat berstatus *Menunggu Verifikasi Bukti Transfer*.
- [x] Tulis Feature Test:
  - [x] Anti-bentrok tanggal menolak overlap melebihi stok & mengizinkan tanggal non-irisan.
  - [x] Checkout keranjang multi-alat membuat 1 `penyewaan` & beberapa `penyewaan_items` dengan total akurat.
  - [x] Akses file privat `bukti_bayar` mengembalikan `403` untuk user lain/tamu.
- [x] Jalankan `php artisan test` & `npm run build` hingga lulus 100%.

---

## FASE 2B — Kontrol Risiko & Operasional Lapangan

### 2B.1. Database Migrations & Models
- [ ] Buat migration penambahan kolom pada `users`: `no_whatsapp`, `alamat`, `kyc_foto_path`, `kyc_status`, `kyc_catatan`, `is_blacklisted`, `blacklist_alasan`.
- [ ] Buat migration penambahan kolom `kelengkapan_standar` (JSON nullable) pada tabel `barang`.
- [ ] Buat migration tabel `inspeksi_unit` (`penyewaan_unit_id`, `tipe`, `checklist_kelengkapan` JSON, `kondisi`, `catatan`, `foto_path`, `petugas_id`) + Model `InspeksiUnit`.
- [ ] Jalankan `php artisan make:notifications-table` (jika belum ada) dan migrasikan tabel `notifications`.

### 2B.2. Verifikasi Identitas (KYC Privat) & Blacklist Penyewa
- [ ] Buat halaman/section **Profil & Verifikasi KYC** bagi Penyewa untuk mengisi WA, alamat, NIK, dan mengunggah foto KTP ke `storage/app/private/kyc/`.
- [ ] Buat route privat terproteksi `GET /private-files/kyc/{user}` (hanya Admin, Petugas, atau pemilik akun sendiri; lainnya `403`).
- [ ] Tambahkan modul **Review KYC** (Setujui / Tolak dengan catatan) serta tombol **Suspend / Blacklist** pada halaman Manajemen Pengguna Admin.
- [ ] Tambahkan guard pada proses checkout agar akun yang `is_blacklisted = true` atau KYC belum terverifikasi (jika diwajibkan di settings) ditolak dengan pesan jelas.

### 2B.3. Inspeksi Kondisi Before–After & Denda Kerusakan
- [ ] Tambahkan input **Checklist Kelengkapan Standar** pada form Master Barang Admin (misal: *Tutup Lensa, Charger, Tas*).
- [ ] Perbarui form **Serah Terima (Petugas)** dengan checklist kelengkapan `before`, catatan kondisi awal, dan unggah foto opsional.
- [ ] Perbarui form **Pengembalian (Petugas)** dengan checklist kelengkapan `after`, status kondisi akhir (`baik`, `rusak_ringan`, `rusak_berat`, `hilang`), foto bukti kerusakan, serta input **Denda Kerusakan**.
- [ ] Perbarui kalkulasi total tagihan akhir (`Biaya Sewa + Denda Telat + Denda Kerusakan - Potongan Deposit`) dan tampilkan rinciannya di halaman Riwayat Penyewa serta Struk PDF.

### 2B.4. Notifikasi In-App & Pengingat Cepat WhatsApp (1-Klik)
- [ ] Buat kelas Notification Laravel (`SewaNotification`) berbasis channel `database` (sinkron) untuk event: pengajuan baru, bukti bayar diunggah, sewa disetujui/ditolak, dan status terlambat.
- [ ] Tambahkan komponen **Lonceng Notifikasi** di navbar Admin, Petugas, dan Penyewa (dengan badge jumlah belum dibaca & tombol *Tandai Semua Dibaca*).
- [ ] Tambahkan tombol **Kirim Pengingat WA** (1-klik membuka `https://wa.me/62...` dengan template teks otomatis berisi kode transaksi, daftar alat, tenggat, dan tagihan) pada daftar transaksi aktif/terlambat Petugas & Admin.

### 2B.5. Seeder & Gerbang Verifikasi Fase 2B
- [ ] Perbarui seeder: akun demo `penyewa@sewaalat.test` berstatus KYC `terverifikasi`, 1 akun penyewa tambahan berstatus `menunggu_verifikasi`, serta 1 transaksi aktif lengkap dengan data `inspeksi_unit`.
- [ ] Tulis Feature Test:
  - [ ] Proteksi `403` pada route `GET /private-files/kyc/{user}` untuk penyewa lain/tamu.
  - [ ] Penyewa yang di-blacklist gagal membuat pengajuan sewa baru.
  - [ ] Proses pengembalian dengan denda kerusakan menghitung total tagihan akhir dengan tepat.
- [ ] Jalankan `php artisan test` & `npm run build` hingga lulus 100%.

---

## FASE 2C — Analitik Pemilik & Ketangguhan Produksi cPanel

### 2C.1. Log Perawatan/Servis Aset & ROI per Unit
- [ ] Buat migration tabel `maintenance_logs` (`unit_barang_id`, `tanggal_masuk`, `tanggal_selesai`, `jenis_kerusakan`, `vendor`, `biaya`, `status`, `catatan`) + Model `MaintenanceLog`.
- [ ] Buat `MaintenanceService` & `Admin\MaintenanceController`:
  - [ ] Saat log servis baru dibuat → status `unit_barang` otomatis menjadi `perawatan`.
  - [ ] Saat log servis diselesaikan → status `unit_barang` otomatis kembali `tersedia`.
- [ ] Tambahkan halaman Vue `Admin/Maintenance/Index.vue` dan kartu/tabel **Ringkasan ROI per Unit** (Total Pendapatan Sewa vs Total Biaya Servis) pada Laporan Admin.

### 2C.2. Ekspor Laporan CSV & Backup Database Pure-PHP
- [ ] Tambahkan endpoint & tombol **Unduh CSV** (streamed UTF-8 BOM untuk Excel) di Pusat Laporan Admin untuk: Pendapatan Sewa, Denda, Inventaris, dan Maintenance.
- [ ] Buat `PurePhpBackupService` menggunakan PDO murni (`SHOW TABLES`, `SHOW CREATE TABLE`, chunked `INSERT INTO`) tanpa fungsi shell.
- [ ] Buat endpoint `GET /admin/backup/download` khusus role `admin` yang mengunduh file `sewaalat_backup_YYYYMMDD_HHMMSS.sql` dan mencatat aksi ke `log_aktivitas`.

### 2C.3. Keamanan Produksi & Otomatisasi Cron Job cPanel
- [ ] Terapkan *Rate Limiting* pada route `POST /login` (5/menit) dan `POST /sewa` (10/menit).
- [ ] Pastikan tombol 1-Klik Demo Login di `Login.vue` hanya tampil jika `APP_DEMO_MODE=true`.
- [ ] Buat Artisan Command `sewa:cek-keterlambatan` untuk menandai transaksi yang melewati `tgl_kembali_rencana` dan mengirim notifikasi in-app otomatis, lalu daftarkan di scheduler harian (`routes/console.php`).

### 2C.4. Seeder, Verifikasi Akhir, & Deployment cPanel
- [ ] Perbarui seeder: 1 unit fisik berstatus `perawatan` beserta catatan di `maintenance_logs`, dan 1 transaksi melewati tenggat untuk demo pengingat WA & keterlambatan.
- [ ] Tulis Feature Test:
  - [ ] Perubahan status otomatis `unit_barang` saat log servis dibuat dan diselesaikan.
  - [ ] Ekspor CSV & Backup `.sql` Pure-PHP mengembalikan HTTP `200` dengan konten valid untuk Admin, dan `403` untuk non-Admin.
  - [ ] Command `sewa:cek-keterlambatan` berjalan tanpa error.
- [ ] Jalankan verifikasi penuh: `php artisan test` & `npm run build` lulus 100%.
- [ ] **Checklist Update ke cPanel (`sewaalat.my.id`):**
  1. Upload kode terbaru ke `~/sewaalat/` dan folder `public/build/` baru ke `~/public_html/sewaalat.my.id/build/`.
  2. Jalankan di Terminal cPanel:
     ```bash
     cd ~/sewaalat
     composer install --optimize-autoloader --no-dev --no-scripts
     php artisan package:discover --ansi
     php artisan migrate --force
     php artisan optimize:clear && php artisan optimize
     ```
  3. Tambahkan 1 Cron Job di cPanel (per menit/harian):
     `/usr/local/bin/php /home/mediaup/sewaalat/artisan schedule:run >> /dev/null 2>&1`