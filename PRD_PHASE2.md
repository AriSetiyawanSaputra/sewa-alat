# Product Requirements Document (PRD) — Phase 2: Commercial-Ready & Portfolio Showcase
**Nama Produk:** SewaAlat (QR Rental & Asset Tracking SaaS)  
**Versi Dokumen:** 2.0 (Phase 2)  
**Status:** Siap Implementasi Bertahap (2A → 2B → 2C)  
**Tech Stack:** Laravel 12, Vue 3 (Inertia.js), Tailwind CSS (Modern Blue & White Theme), MySQL (InnoDB), DomPDF, Simple QRCode, html5-qrcode  
**Target Lingkungan Produksi:** Shared Hosting cPanel (PHP 8.3, LiteSpeed, tanpa `proc_open`/`exec`, `QUEUE_CONNECTION=sync`)

---

## 1. Ringkasan Eksekutif & Tujuan Fase 2
Pada **Fase 1 (MVP)**, SewaAlat telah berhasil membangun fondasi manajemen inventaris berbasis 3-layer identity, pelacakan QR Code, transaksi sewa dasar, cetak stiker/struk PDF, dan deployment produksi di `https://sewaalat.my.id`.

**Fase 2** bertujuan mengangkat SewaAlat dari sistem pencatatan dasar menjadi **platform rental peralatan siap komersial** sekaligus **portofolio software engineering tingkat lanjut** yang menonjolkan penyelesaian masalah dunia nyata:
1. **Integritas Jadwal & Transaksi Multi-Alat:** Mendukung penyewaan banyak alat/paket dalam 1 transaksi dengan validasi bentrok tanggal (*date-range availability*).
2. **Alur Keuangan & Risiko Lapangan:** Verifikasi pembayaran (Tunai/Transfer/QRIS), pencatatan jaminan/deposit, inspeksi *before–after*, denda kerusakan, serta KYC privat penyewa.
3. **Analitik Pemilik & Ketangguhan cPanel:** Pelacakan biaya servis per unit, ekspor CSV, backup database `.sql` *pure-PHP* (mengatasi limitasi `proc_open` shared hosting), dan otomatisasi status terlambat via Cron Job cPanel.

---

## 2. Prinsip Arsitektur & Batasan Produksi
* **Backward Compatibility:** Tidak merusak fitur Fase 1 (QR Scanner, Cetak Stiker PDF, Struk Thermal 80mm/A5, RBAC 3 peran, dan log aktivitas).
* **cPanel-First Engineering:**
  * Seluruh proses latar belakang berjalan sinkron (`QUEUE_CONNECTION=sync`) atau dijadwalkan lewat 1 Cron Job cPanel (`php artisan schedule:run`).
  * Fitur Backup Database **wajib menggunakan Pure-PHP PDO** (dilarang memanggil `mysqldump` via `exec`/`shell_exec`/`proc_open`).
* **Keamanan File Privat:** Dokumen sensitif (foto KTP/KYC penyewa & bukti transfer) **wajib** disimpan di disk `local` (`storage/app/private/...`) dan disajikan hanya melalui Controller terproteksi middleware RBAC, bukan melalui symlink `public/storage`.
* **Konsistensi UI/UX:** Seluruh antarmuka Fase 2 wajib mengikuti **Tema Biru & Putih Modern** (*Clean SaaS Light Theme*, aksen `blue-600`, permukaan `slate-50`/`white`, warna semantik tetap terjaga).

---

## 3. Rincian Fitur Berdasarkan Tahapan Implementasi

### FASE 2A — Inti Transaksi Komersial & Anti-Bentrok

#### 2A.1. Keranjang Sewa Multi-Alat & Paket Bundling
* **Deskripsi:** Penyewa dapat menambahkan lebih dari satu jenis `barang` (misal: 1 Bodi Kamera + 1 Lensa + 2 Baterai) ke dalam **Keranjang Sewa** lalu melakukan *checkout* menjadi **1 Kode Transaksi** tunggal. Admin juga dapat membuat **Paket Bundling** (kumpulan beberapa barang dengan tarif paket khusus).
* **Aturan Bisnis:**
  * 1 transaksi dapat memiliki banyak baris item (`penyewaan_items`), dan tiap item dialokasikan ke unit fisik spesifik (`penyewaan_unit`) saat disetujui petugas.
  * Batas kuota aktif penyewa (default 3 transaksi aktif bersamaan, dapat diatur di Pengaturan Toko) tetap dihitung berdasarkan jumlah transaksi `penyewaan` aktif.
  * Struk Thermal 80mm & Bukti A5 otomatis merinci seluruh item dalam 1 transaksi beserta subtotal masing-masing.

#### 2A.2. Booking Berbasis Tanggal & Anti-Bentrok (*Date-Range Availability*)
* **Deskripsi:** Ketersediaan stok dihitung berdasarkan rentang tanggal sewa (`tgl_mulai` s.d. `tgl_selesai`), bukan hanya status unit hari ini.
* **Logika Anti-Bentrok:**
  * Dua jadwal dianggap bentrok jika: `existing_mulai <= request_selesai AND existing_selesai >= request_mulai` pada transaksi berstatus `menunggu` atau `disetujui`.
  * Jumlah unit tersedia pada rentang tanggal = `(Total Unit Fisik Layak Pakai) - (Total Unit Terpesan di Rentang Tanggal Tersebut)`.
  * Pengecekan wajib dilakukan di dalam `DB::transaction()` dengan *row locking* (`lockForUpdate()`) saat checkout & persetujuan untuk mencegah *race condition* (double booking).
* **Tampilan UI:** Halaman detail barang menampilkan **Kalender Ketersediaan** (atau *date-range picker* real-time) yang langsung menghitung sisa unit tersedia pada tanggal yang dipilih penyewa.

#### 2A.3. Alur Pembayaran, Unggah Bukti Bayar, & Pencatatan Jaminan (Deposit)
* **Deskripsi:** Mendukung alur pembayaran transparan tanpa ketergantungan payment gateway berbayar.
* **Fitur Utama:**
  * Pilihan metode bayar: **Tunai di Tempat**, **Transfer Bank**, atau **QRIS Toko** (menampilkan nomor rekening/gambar QRIS dari Pengaturan Toko).
  * Penyewa dapat mengunggah **foto bukti transfer/QRIS** (validasi `jpg/jpeg/png/webp`, maks 2 MB, disimpan di disk privat).
  * Petugas/Admin memiliki tombol **Verifikasi Pembayaran (Lunas)** atau **Tolak Bukti** (dengan catatan alasan).
  * Pencatatan **Jaminan / Deposit** pada transaksi: jenis jaminan (`KTP/SIM Asli`, `Deposit Uang`, atau `Tanpa Jaminan`), nominal deposit (jika uang), serta status pengembalian jaminan (`Ditahan` / `Dikembalikan` / `Dipotong Denda`).

#### 2A.4. Halaman Pengaturan Toko Dinamis (*App Settings*)
* **Deskripsi:** Panel khusus Admin untuk mengelola profil bisnis tanpa mengubah kode.
* **Parameter yang Dikelola (tabel `settings` key-value):**
  * Identitas: Nama Rental, Tagline, Logo Toko, Alamat Gudang, Nomor WhatsApp Admin.
  * Pembayaran: Nama Bank, Nomor Rekening, Atas Nama, Gambar QRIS Toko.
  * Operasional: Batas Maksimal Transaksi Aktif Penyewa (default `3`), Jam Operasional, dan Catatan Kaki (Footer) Struk & PDF.

---

### FASE 2B — Kontrol Risiko & Operasional Lapangan

#### 2B.1. Inspeksi Kondisi *Before–After* & Denda Kerusakan
* **Deskripsi:** Meminimalkan sengketa kondisi alat antara penyewa dan petugas.
* **Alur Kerja:**
  * **Master Kelengkapan:** Admin dapat mengisi daftar kelengkapan standar per `barang` (format JSON/list, contoh: *Tutup Lensa, Charger, Tas Kamera, Strap*).
  * **Saat Serah Terima (Before):** Petugas mencentang kelengkapan yang diserahkan, mencatat kondisi awal, dan (opsional) mengambil foto kondisi serah terima.
  * **Saat Pengembalian (After):** Petugas mencentang kelengkapan yang kembali, mencatat kondisi akhir (`baik`, `rusak_ringan`, `rusak_berat`, `hilang`), mengunggah foto bukti jika ada kerusakan, dan mengisi **Biaya Denda Kerusakan/Kehilangan** (terpisah dari denda keterlambatan).
  * **Total Tagihan Akhir:** `Total Biaya Sewa + Denda Keterlambatan + Denda Kerusakan - Potongan Deposit (jika ada)`.

#### 2B.2. Verifikasi Identitas Penyewa (KYC Privat) & Daftar Hitam (*Blacklist*)
* **Deskripsi:** Pengamanan aset bernilai tinggi sebelum penyewa dapat bertransaksi.
* **Fitur Utama:**
  * Penyewa melengkapi profil: Nomor WhatsApp aktif, Alamat Domisili, NIK, dan unggah **Foto KTP/Kartu Identitas** (disimpan di `storage/app/private/kyc/`).
  * Status KYC akun: `belum_lengkap`, `menunggu_verifikasi`, `terverifikasi`, `ditolak`.
  * Admin/Petugas dapat meninjau foto KYC melalui endpoint terproteksi (`GET /private-files/kyc/{user}` dengan middleware `role:admin,petugas`) lalu menyetujui atau menolak dengan catatan.
  * **Fitur Suspend / Blacklist:** Admin dapat menandai akun penyewa sebagai `diblokir` (disertai alasan), sehingga akun tersebut tidak dapat mengajukan penyewaan baru.

#### 2B.3. Notifikasi In-App & Pengingat Cepat WhatsApp (1-Klik)
* **Notifikasi In-App:** Lonceng notifikasi di navbar untuk semua peran (contoh: *Pengajuan sewa baru masuk*, *Bukti transfer diunggah*, *Sewa disetujui*, *Tenggat pengembalian H-1 / Terlambat*). Menggunakan tabel `notifications` bawaan Laravel secara sinkron.
* **Pengingat Cepat WhatsApp (1-Klik):** Pada daftar transaksi aktif/terlambat di halaman Petugas & Admin, tersedia tombol **"Kirim WA"** yang membuka `https://wa.me/62...` dengan pesan otomatis terisi (Nama Penyewa, Kode Transaksi, Daftar Alat, Tenggat Kembali, dan Sisa Tagihan).

---

### FASE 2C — Analitik Pemilik & Ketangguhan Produksi cPanel

#### 2C.1. Log Perawatan & Servis Aset (*Maintenance Tracking*)
* **Deskripsi:** Mencatat riwayat perbaikan setiap `unit_barang` yang berstatus `perawatan` atau `rusak`.
* **Data yang Dicatat:** `unit_barang_id`, tanggal masuk servis, jenis kerusakan, nama teknisi/vendor, estimasi/biaya perbaikan (`decimal`), status servis (`proses` / `selesai`), tanggal selesai, dan catatan.
* **Otomatisasi & Analitik:**
  * Saat log servis dibuat → status `unit_barang` otomatis berubah menjadi `perawatan`.
  * Saat log servis ditandai `selesai` → status `unit_barang` otomatis kembali menjadi `tersedia`.
  * **Ringkasan ROI per Unit (Admin):** Menampilkan perbandingan *Total Pendapatan Sewa Unit* vs *Total Biaya Servis Unit* agar pemilik tahu aset mana yang paling menguntungkan atau sudah tidak layak pakai.

#### 2C.2. Ekspor Laporan CSV/Excel & Backup Database Pure-PHP
* **Ekspor CSV:** Menambahkan tombol **"Unduh CSV"** di samping "Unduh PDF" pada Pusat Laporan Admin (Pendapatan Sewa, Denda, Inventaris, dan Maintenance) menggunakan *streamed response* UTF-8 BOM agar langsung rapi saat dibuka di Microsoft Excel.
* **Backup Database `.sql` (Pure-PHP PDO):**
  * Khusus role `admin`, menyediakan tombol **"Unduh Backup Database (.sql)"** di menu Pengaturan/Laporan.
  * Diimplementasikan menggunakan **Pure-PHP PDO** (`SHOW TABLES`, `SHOW CREATE TABLE`, dan `SELECT` ber-chunk menghasilkan `INSERT INTO ...`) sehingga **100% kompatibel dengan shared hosting cPanel tanpa `exec`/`proc_open`**.
  * Setiap aktivitas unduhan backup otomatis dicatat di `log_aktivitas`.

#### 2C.3. Penguatan Keamanan & Otomatisasi Cron Job cPanel
* **Rate Limiting:** Pembatasan percobaan pada endpoint `POST /login` (maks 5/menit per IP+email) dan `POST /sewa` (maks 10/menit per user).
* **Guard Mode Demo:** Tombol 1-Klik Demo Login di halaman `/login` hanya tampil jika `config('app.demo_mode') === true` (`APP_DEMO_MODE=true`).
* **Scheduler Otomatis (Cron Job cPanel):** Command artisan `php artisan sewa:cek-keterlambatan` dijadwalkan harian untuk menandai transaksi yang melewati `tgl_kembali_rencana` sebagai terlambat dan membuat notifikasi in-app otomatis bagi penyewa dan petugas.

---

## 4. Rancangan Perubahan Skema Database (Ringkas)

### Tabel Baru
1. `settings`: `id`, `key` (unique), `value` (text, nullable), `group` (`toko`, `pembayaran`, `operasional`), `timestamps`.
2. `paket_bundling` & `paket_bundling_items`: menyimpan paket bundling barang beserta `harga_paket_per_hari`.
3. `penyewaan_items`: `id`, `penyewaan_id`, `barang_id`, `jumlah`, `tarif_harian_snapshot`, `subtotal`, `timestamps`.
4. `inspeksi_unit`: `id`, `penyewaan_unit_id`, `tipe` (`serah_terima` / `pengembalian`), `checklist_kelengkapan` (json), `kondisi`, `catatan`, `foto_path` (nullable), `petugas_id`, `timestamps`.
5. `maintenance_logs`: `id`, `unit_barang_id`, `tanggal_masuk`, `tanggal_selesai` (nullable), `jenis_kerusakan`, `vendor`, `biaya` (decimal 12,2), `status` (`proses` / `selesai`), `catatan`, `timestamps`.
6. `notifications`: tabel notifikasi standar Laravel (`php artisan notifications:table`).

### Penambahan Kolom pada Tabel Existing
* `users`: `no_whatsapp`, `alamat`, `kyc_foto_path` (privat), `kyc_status` (enum), `kyc_catatan`, `is_blacklisted` (boolean, default `false`), `blacklist_alasan`.
* `barang`: `kelengkapan_standar` (json, nullable).
* `penyewaan`: `metode_pembayaran` (`tunai`, `transfer`, `qris`), `bukti_bayar_path` (privat, nullable), `status_verifikasi_bayar` (`belum_upload`, `menunggu`, `terverifikasi`, `ditolak`), `jenis_jaminan`, `nominal_deposit` (decimal 12,2), `status_deposit`, `denda_kerusakan` (decimal 12,2, default `0`).

---

## 5. Spesifikasi Seeder Demo Fase 2 (Khusus Portofolio)
Agar perekrut/penguji yang membuka `https://sewaalat.my.id` langsung merasakan aplikasi yang hidup, `DatabaseSeeder` Fase 2 wajib menyediakan skenario data awal:
1. **Pengaturan Toko Default:** Profil "SewaAlat Pro Rental", nomor rekening demo, dan batas kuota `3`.
2. **2 Paket Bundling Siap Sewa:** misal *Paket Liputan Video (Sony A7 IV + Lensa 24-70mm + 2 Baterai)* dengan harga hemat.
3. **Status Transaksi Beragam:**
   * 1 transaksi multi-alat berstatus **Menunggu Verifikasi Bukti Transfer** (siap diuji petugas).
   * 1 transaksi aktif berstatus **Disetujui** lengkap dengan data jaminan & checklist serah terima.
   * 1 transaksi **Terlambat** (siap diuji tombol Pengingat WA & proses pengembalian + denda).
4. **Status KYC & Maintenance:**
   * Akun demo `penyewa@sewaalat.test` berstatus KYC **Terverifikasi** agar bisa langsung tes checkout tanpa terhambat.
   * 1 akun penyewa tambahan berstatus **Menunggu Verifikasi KYC** agar Admin bisa menguji fitur review KYC.
   * 1 unit fisik berstatus **Perawatan** lengkap dengan catatan di `maintenance_logs`.

---

## 6. Kriteria Penerimaan (*Acceptance Criteria*) & Gerbang Verifikasi
Setiap sub-fase (2A, 2B, 2C) dianggap **SELESAI** hanya jika seluruh syarat berikut terpenuhi:
1. **Zero Regression:** Seluruh Feature Test Fase 1 tetap lulus 100%.
2. **Feature Test Baru Wajib Lulus:**
   * Tes anti-bentrok tanggal (*date-range overlap*) menolak booking yang melebihi stok pada tanggal beririsan dan mengizinkan booking pada tanggal non-irisan.
   * Tes akses file privat (`kyc` & `bukti_bayar`) mengembalikan `403 Forbidden` jika diakses oleh penyewa lain atau tamu tanpa login.
   * Tes generator backup `.sql` pure-PHP menghasilkan respons `200 OK` dengan konten SQL valid tanpa memanggil fungsi shell.
   * Tes alur inspeksi & denda kerusakan menghitung total tagihan akhir secara akurat.
3. **Build & Produksi:** `npm run build` dan `php artisan test` lulus 100% tanpa error, serta migrasi aman dijalankan di cPanel menggunakan `php artisan migrate --force`.