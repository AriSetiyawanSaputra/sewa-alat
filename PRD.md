# Product Requirements Document (PRD)

## SewaAlat — Platform Manajemen Penyewaan & Pelacakan Inventaris Alat Berbasis QR Code

| Metadata | Detail |
| :--- | :--- |
| **Nama Produk** | **SewaAlat** (Equipment Rental & Asset Tracking System) |
| **Versi Dokumen** | 2.0.0 (Commercial & Portfolio Production Specification) |
| **Target Penggunaan** | Bisnis Rental Peralatan (Kamera/Produksi Video, Sound System & Event, Perkakas Konstruksi, Perlengkapan Outdoor, Perangkat IT) & Inventaris Operasional Perusahaan |
| **Target Audiens** | Tim Developer (Backend/Frontend), QA Engineer, AI Coding Agent, Pemilik Bisnis Rental |
| **Tech Stack Utama** | Laravel (PHP 8.2+), Vue.js 3, Inertia.js, Tailwind CSS, MySQL/MariaDB (InnoDB) |

---

## 1. Ringkasan Eksekutif & Latar Belakang Masalah

### 1.1 Latar Belakang Masalah
Bisnis penyewaan peralatan maupun pengelolaan aset operasional perusahaan sering menghadapi kendala kritis ketika masih mengandalkan pencatatan manual atau spreadsheet:
1. **Ketidakakuratan Pelacakan Unit Fisik:** Pencatatan stok agregat (misalnya "10 Kamera Mirrorless") tidak mampu menjawab *unit fisik mana* yang sedang disewa pelanggan tertentu, unit mana yang sering mengalami kerusakan, atau di rak gudang mana sebuah aksesori seharusnya disimpan.
2. **Proses Serah Terima Lambat & Rawan Sengketa:** Pencatatan manual saat *check-out* dan *check-in* memakan waktu lama, rentan salah catat nomor seri, serta sering memicu perselisihan terkait kondisi fisik alat saat kembali maupun perhitungan biaya sewa dan denda keterlambatan.
3. **Sulitnya Audit Gudang (*Stock Opname*):** Pengecekan berkala di gudang membutuhkan waktu lama dan sering gagal mendeteksi unit yang hilang atau salah penempatan antar lokasi cabang/gudang.

### 1.2 Tujuan Produk
Membangun **SewaAlat**, platform web *end-to-end* yang mendigitalisasi operasional penyewaan dan manajemen aset fisik secara presisi berbasis **QR Code**, dengan kapabilitas utama:
* **Fleksibilitas Model Bisnis:** Mendukung penyewaan komersial berbayar (*tarif sewa harian* & *denda per hari* yang dapat dikonfigurasi per barang) maupun peminjaman inventaris internal perusahaan (tarif `0`).
* **Pelacakan Aset Individual Tiga Lapis:** Melacak setiap unit fisik secara unik dengan stiker QR Code dan pengelompokan lokasi gudang/rak.
* **Operasional Lapangan Mobile-First:** Mempercepat proses serah terima, pengembalian, dan *stock opname* menggunakan kamera smartphone petugas gudang.
* **Akuntabilitas & Transparansi Keuangan:** Perhitungan otomatis biaya sewa, denda keterlambatan, status pembayaran, serta *audit trail* (`log_aktivitas`) yang komprehensif.

### 1.3 Arsitektur & Tech Stack
* **Backend Framework:** Laravel 11.x / 12.x (PHP 8.2+)
* **Frontend Stack:** Vue.js 3 (Composition API) + Inertia.js + Tailwind CSS (SPA experience dengan routing server-side Laravel)
* **Database:** MySQL 8.0+ / MariaDB 10.6+ (Storage Engine: `InnoDB`, Charset: `utf8mb4`, Collation: `utf8mb4_unicode_ci`)
* **Library Pendukung Wajib:**
  * `html5-qrcode` (NPM): Pemindaian QR Code *real-time* melalui kamera browser HP (WebRTC/MediaDevices API).
  * `simplesoftwareio/simple-qrcode` (Composer): Generasi QR Code (SVG/PNG) untuk tampilan antarmuka dan stiker cetak.
  * `barryvdh/laravel-dompdf` (Composer): Ekspor laporan keuangan/aset/opname ke PDF serta *layouting* stiker QR siap cetak dengan presisi ukuran milimeter.
* **Pendekatan Desain:** *Mobile-First* untuk antarmuka Petugas Operasional/Gudang (pemindaian QR di lapangan) dan *Desktop-Friendly* untuk Admin/Owner (manajemen katalog, cetak label massal, laporan) serta Penyewa.

---

## 2. User Personas & Matriks Hak Akses (RBAC)

### 2.1 User Personas
1. **Admin / Owner (`admin`)**
   * **Perangkat Utama:** Desktop / Laptop.
   * **Kebutuhan:** Mengatur kategori dinamis beserta warna identitasnya, mengelola katalog barang dan tarif sewa, mendaftarkan unit fisik baru, mencetak stiker QR secara massal, memantau *audit log*, serta mengekspor laporan pendapatan, denda, dan kondisi aset.
2. **Petugas Operasional / Staf Gudang (`petugas`)**
   * **Perangkat Utama:** Smartphone (Android/iOS via Browser Chrome/Safari).
   * **Kebutuhan:** Memverifikasi pesanan sewa yang masuk, memindai QR Code unit saat serah terima (*check-out*) dan pengembalian (*check-in*), mencatat kondisi fisik alat, mengonfirmasi pembayaran sewa/denda, serta menjalankan *stock opname* berkala di gudang.
3. **Penyewa / Pelanggan (`penyewa`)**
   * **Perangkat Utama:** Smartphone atau Desktop.
   * **Kebutuhan:** Menjelajahi katalog peralatan yang tersedia secara *real-time*, melihat estimasi tarif sewa harian, mengajukan penyewaan, memantau tenggat waktu pengembalian, serta melihat rincian tagihan sewa dan denda.

### 2.2 Matriks Hak Akses (RBAC)

| Modul / Fitur | Admin / Owner | Petugas Operasional | Penyewa / Pelanggan |
| :--- | :---: | :---: | :---: |
| **Autentikasi & Profil Pribadi** | CRUD (Sendiri) | CRUD (Sendiri) | CRUD (Sendiri) |
| **Manajemen Akun Pengguna (`users`)** | Full CRUD | Read (Data Penyewa) | - |
| **Manajemen Kategori Dinamis (`kategori`)** | Full CRUD | Read | Read |
| **Manajemen Katalog Barang (`barang`)** | Full CRUD | Read | Read (Katalog Publik/Aktif) |
| **Manajemen Unit Fisik (`unit_barang`)** | Full CRUD | Read & Update Kondisi/Status | - |
| **Generator & Cetak Stiker QR (PDF)** | Full Access | Read / Cetak Ulang | - |
| **Pengajuan Penyewaan (`penyewaan`)** | Read | Read | Create & Read (Milik Sendiri) |
| **Verifikasi & Serah Terima (Scan QR)** | Read / Override | Full Action (Scan QR) | - |
| **Pengembalian & Pencatatan Kondisi** | Read | Full Action (Scan QR) | Read (Milik Sendiri) |
| **Pembayaran Sewa & Denda** | Read & Ekspor | Process & Konfirmasi Lunas | Read (Milik Sendiri) |
| **Sesi Stock Opname Gudang** | Read & Ekspor | Full Action (Scan QR) | - |
| **Audit Trail (`log_aktivitas`)** | Read & Filter | - | - |
| **Ekspor Laporan PDF** | Full Access | Laporan Opname/Harian | - |

---

## 3. Spesifikasi Fitur Fungsional & User Stories

### Modul A: Autentikasi & Manajemen Pengguna
* **US-A1:** Sebagai Pengguna, saya dapat mendaftar/login menggunakan Email dan password agar masuk ke dashboard sesuai peran (`admin`, `petugas`, `penyewa`).
* **US-A2:** Sebagai Admin, saya dapat mengelola akun pengguna, memverifikasi identitas pelanggan (`nik_identitas` berupa KTP/SIM/Paspor dan `alamat`), serta mengaktifkan/menonaktifkan akun.
* **Spesifikasi Teknis:** Menggunakan Laravel Breeze/Fortify dengan middleware `role:admin`, `role:petugas`, `role:penyewa`.

### Modul B: Kategori Dinamis, Katalog Barang & Sistem Identitas Tiga Lapis
* **US-B1:** Sebagai Admin, saya dapat menambah dan mengubah `kategori` alat secara dinamis beserta `kode_kategori` unik dan `kode_warna` (format Hex, misal `#2563EB`) untuk strip identitas pada stiker QR.
* **US-B2:** Sebagai Admin, saya dapat mengelola katalog `barang` meliputi *Barcode Pabrik (EAN/UPC)*, tipe pelabelan (`unit`, `boks`, `bendera`), `tarif_sewa_harian`, dan `denda_per_hari`.
* **US-B3:** Sebagai Admin, saya dapat mendaftarkan unit fisik baru (`unit_barang`) di mana sistem otomatis menghasilkan **Kode Aset Internal** (`KATEGORI-NOMOR_URUT`, contoh: `CAM-0001`).
* **US-B4:** Sebagai Admin/Petugas, saya dapat menempatkan unit fisik pada `lokasi_gudang` (contoh: `Gudang Utama`, `Cabang Selatan`) dan `kode_rak` (contoh: `RAK-A01`, `ZONA-B2`) serta mengunggah `foto_awal` saat uji baca stiker.

**Aturan Sistem Identitas Tiga Lapis:**
1. **Lapis 1 — Barcode Pabrik (EAN/UPC):** Disimpan di tabel `barang` hanya untuk identifikasi model/produk pabrikan (bukan identitas unit fisik).
2. **Lapis 2 — Kode Aset Internal (`KATEGORI-XXXX`):**
   * Format: `[KODE_KATEGORI]-[4 DIGIT ANGKA]` (contoh: `CAM-0001`, `AUD-0014`, `TLS-0008`).
   * **Immutability:** Kode tidak memuat tahun pembelian atau nama gudang agar tetap valid apabila alat dipindahkan antar cabang/gudang.
   * **Monotonic Sequence:** Nomor urut per kategori disimpan dalam *sequence counter* (`last_sequence`) dan **tidak pernah dipakai ulang** meskipun unit sebelumnya dihapus (*soft delete*) atau berstatus `hilang`.
   * **Contoh Sampel Kategori Dinamis:**
     * `CAM` — Kamera & Lensa (`#2563EB` / Biru)
     * `AUD` — Audio & Sound System (`#16A34A` / Hijau)
     * `TLS` — Perkakas & Mesin (`#EA580C` / Oranye)
     * `OUT` — Perlengkapan Outdoor (`#9333EA` / Ungu)
     * `IT` — Laptop & Jaringan (`#0284C7` / Biru Muda)
3. **Lapis 3 — Nomor Seri (Serial Number):** Disimpan per unit pada kolom `nomor_seri` di tabel `unit_barang` untuk kebutuhan garansi pabrikan dan klaim asuransi.

**Aturan Tingkat Pelabelan:**
* **1 Stiker Unik per Unit (`tipe_pelabelan = 'unit'`):** Kamera, lensa, mixer audio, speaker aktif, bor listrik, tenda, laptop, proyektor.
* **Per Boks/Kelompok (`tipe_pelabelan = 'boks'`):** Barang habis pakai/aksesoris massal (baterai cadangan, pasak tenda, baut/sekrup, konektor) dicatat berdasarkan kuantitas boks/stok.
* **Label Bendera (`tipe_pelabelan = 'bendera'`):** Kabel panjang (XLR, HDMI, kabel roll) & adaptor daya yang dipasang melingkar di ujung dekat konektor.

### Modul C: Generator & Cetak Stiker QR Code
* **US-C1:** Sebagai Admin, saya dapat memilih satu atau beberapa `unit_barang` (*batch selection*) untuk dicetak stikernya dalam format PDF siap potong.
* **US-C2:** Sebagai Admin, saya dapat memilih template ukuran label sesuai dimensi fisik perangkat:
  * `50 x 25 mm` (Perangkat besar/sedang: Speaker, Genset, Bodi Kamera, Mesin Bor, Laptop).
  * `30 x 15 mm` (Perangkat kecil: Lensa, Mikrofon, Baterai Pack, Walkie-Talkie).
  * `20 x 50 mm` (Label Bendera Kabel & Adaptor — layout memanjang untuk dilipat).
* **Elemen Wajib pada Stiker:**
  1. Header: **`SEWAALAT`**
  2. QR Code (berisi string `kode_aset` saja, misal `CAM-0001`, agar densitas rendah dan cepat terbaca kamera).
  3. Teks Kode Aset terbaca mata (*Bold, Monospace*).
  4. Nama Alat & Kode Rak (contoh: `Sony A7 IV | RAK-A01`).
  5. Strip warna dinamis di tepi stiker sesuai `kategori.kode_warna`.
  6. Rekomendasi bahan cetak: stiker *vinyl/polyester* laminasi tahan air dan goresan.

### Modul D: Transaksi Penyewaan & Pengembalian (Kamera Scan QR)
* **US-D1 (Penyewa):** Saya dapat melihat katalog barang yang memiliki `stok_tersedia > 0` beserta `tarif_sewa_harian`, memilih barang & jumlah, menentukan `tgl_sewa` dan `tgl_kembali_rencana`, lalu melihat kalkulasi otomatis `durasi_hari` dan `total_biaya_sewa` sebelum mengirim pengajuan.
* **US-D2 (Sistem):** Sistem menolak pengajuan jika penyewa sudah memiliki **3 transaksi aktif** (berstatus `menunggu` atau `disetujui`) secara bersamaan, atau jika `jumlah_sewa` melebihi `stok_tersedia`.
* **US-D3 (Petugas — Verifikasi & Serah Terima):** Saya dapat membuka pengajuan berstatus `menunggu`, lalu:
  * **Menolak (`ditolak`):** Wajib mengisi `catatan_penolakan`.
  * **Menyetujui (`disetujui`):** Membuka kamera scanner (`html5-qrcode`), memindai QR Code unit fisik yang diserahkan hingga sesuai `jumlah_sewa`. Sistem memvalidasi bahwa unit cocok dengan `id_barang` dan berstatus `tersedia`. Petugas juga dapat menandai `status_pembayaran` (`belum_bayar` / `lunas`).
* **US-D4 (Petugas — Pengembalian):** Saya dapat memindai QR Code unit yang dikembalikan (atau memilih transaksi aktif), mencatat `kondisi_kembali` (`baik`, `rusak ringan`, `rusak berat`) dan catatan kerusakan per unit, lalu menyelesaikan pengembalian.

### Modul E: Perhitungan Biaya Sewa & Denda Keterlambatan Otomatis
* **US-E1 (Kalkulasi Sewa):** Saat pengajuan dibuat, sistem menghitung biaya sewa dasar:
  $$\text{Durasi Hari} = \max(1, \text{selisih hari}(\text{tgl\_kembali\_rencana}, \text{tgl\_sewa}))$$
  $$\text{Total Biaya Sewa} = \text{Durasi Hari} \times \text{Jumlah Sewa} \times \text{tarif\_sewa\_harian}$$
  *(Jika `tarif_sewa_harian = 0`, transaksi berfungsi sebagai peminjaman inventaris internal gratis).*
* **US-E2 (Kalkulasi Denda):** Saat pengembalian diproses, sistem menghitung denda keterlambatan secara otomatis menggunakan tarif `denda_per_hari` dari masing-masing barang:
  $$\text{Hari Terlambat} = \max(0, \text{selisih hari}(\text{tgl\_kembali}, \text{tgl\_kembali\_rencana}))$$
  $$\text{Total Denda} = \text{Hari Terlambat} \times \text{Jumlah Sewa} \times \text{denda\_per\_hari}$$
* **US-E3:** Petugas dapat memperbarui status pelunasan biaya sewa (`status_pembayaran`) maupun denda (`status_denda`), dan Penyewa dapat melihat seluruh rincian tagihan pada halaman riwayat transaksi.

### Modul F: Stock Opname Gudang
* **US-F1:** Sebagai Petugas Gudang, saya dapat memulai sesi *Stock Opname* dengan memilih `lokasi_gudang` target (misal: `Gudang Utama`).
* **US-F2:** Sistem memuat daftar seluruh unit yang terdaftar di gudang tersebut. Petugas memindai satu per satu QR Code unit menggunakan kamera HP.
* **US-F3:** Sistem mengklasifikasikan hasil pemindaian secara *real-time*:
  * **Cocok (`cocok`):** Unit terdaftar di gudang tersebut dan berhasil dipindai.
  * **Salah Lokasi (`salah_lokasi`):** Unit berhasil dipindai, namun di database terdaftar di `lokasi_gudang` lain.
  * **Hilang / Belum Ditemukan (`hilang`):** Unit terdaftar di gudang tersebut, tidak sedang berstatus `dipinjam`/`disewa`, namun tidak terpindai hingga sesi ditutup.
* **US-F4:** Admin/Petugas dapat mengekspor Berita Acara Stock Opname ke format PDF.

### Modul G: Laporan Keuangan, Aset & Audit Trail (`log_aktivitas`)
* **US-G1:** Sebagai Sistem, setiap pengajuan baru, persetujuan, penolakan, pembayaran, pengembalian, dan perubahan status unit wajib dicatat otomatis ke tabel `log_aktivitas` (via Laravel Model Observer / Event Listener).
* **US-G2:** Sebagai Admin, saya dapat memfilter dan mengekspor laporan PDF untuk: (1) Laporan Transaksi & Pendapatan Sewa per Periode, (2) Laporan Denda Keterlambatan, (3) Laporan Inventaris & Kondisi Aset per Gudang, serta (4) Riwayat Audit Log.

---

## 4. Alur Kerja (User Flow) & State Machine Status

### 4.1 State Machine Status Penyewaan

```text
                  +------------------+
                  |    menunggu      |  (Kuota aktif penyewa +1)
                  +--------+---------+
                           |
             +-------------+-------------+
             | (Petugas Tolak +          | (Petugas Setuju +
             |  Wajib Alasan)            |  Scan QR Unit Fisik)
             v                           v
    +--------+---------+        +--------+---------+
    |     ditolak      |        |    disetujui     |  (Stok barang -N,
    +------------------+        | (Sedang Disewa)  |   Status unit -> 'dipinjam')
    (Kuota aktif -1)            +--------+---------+
                                         |
                                         | (Petugas Scan QR Kembali +
                                         |  Catat Kondisi + Hitung Denda)
                                         v
                                +--------+---------+
                                |   dikembalikan   |  (Stok barang +N*,
                                +------------------+   Status unit -> 'tersedia'/'rusak',
                                                       Kuota aktif -1)
```

*\*Catatan: Jika kondisi unit saat kembali adalah `rusak berat`, status unit diubah menjadi `rusak` sehingga tidak otomatis menambah `stok_tersedia` pada tabel `barang` hingga selesai diperbaiki.*

### 4.2 SOP Siklus Hidup Aset (Asset Lifecycle Flow)
1. **Registrasi Aset:** Admin input Katalog Barang (termasuk tarif sewa & denda) $\rightarrow$ Tambah Unit Fisik Baru.
2. **Auto-Generate Kode:** Sistem menerbitkan `kode_aset` unik secara otomatis (misal `CAM-0001`).
3. **Pelabelan:** Admin cetak PDF stiker berheader `SEWAALAT` $\rightarrow$ Tempel pada posisi aman di bodi alat.
4. **Uji Baca & Dokumentasi:** Petugas memindai QR Code yang baru ditempel untuk memastikan keterbacaan & mengunggah `foto_awal` kondisi fisik.
5. **Operasional Sewa:** Unit aktif disewakan (Scan Serah Terima $\rightarrow$ Scan Pengembalian).
6. **Audit Gudang:** Stock Opname berkala per `lokasi_gudang`.

---

## 5. Rancangan Skema Database Lengkap

Engine: **InnoDB** | Charset: **`utf8mb4`** | Collation: **`utf8mb4_unicode_ci`**

### 5.1 Daftar Tabel & Spesifikasi Kolom

#### 1. `users`
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `nama` | `VARCHAR(100)` | NOT NULL |
| `email` | `VARCHAR(100)` | UNIQUE, NOT NULL |
| `nik_identitas` | `VARCHAR(30)` | UNIQUE, NULLABLE (KTP / SIM / Paspor untuk verifikasi jaminan) |
| `password` | `VARCHAR(255)` | NOT NULL (Bcrypt/Argon2) |
| `role` | `ENUM('admin','petugas','penyewa')` | NOT NULL, DEFAULT `'penyewa'` |
| `no_hp` | `VARCHAR(20)` | NULLABLE |
| `alamat` | `TEXT` | NULLABLE |
| `is_active` | `BOOLEAN` | DEFAULT `true` |
| `created_at`, `updated_at` | `TIMESTAMP` | Standard Laravel |

#### 2. `kategori`
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id_kategori` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `kode_kategori` | `VARCHAR(10)` | UNIQUE, NOT NULL (misal: `CAM`, `AUD`, `TLS`, `OUT`, `IT`) |
| `nama_kategori` | `VARCHAR(100)` | NOT NULL |
| `kode_warna` | `VARCHAR(7)` | NOT NULL, DEFAULT `'#2563EB'` (Format Hex untuk strip stiker QR) |
| `last_sequence` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` (Counter nomor urut aset, tidak pernah di-reset) |
| `created_at`, `updated_at` | `TIMESTAMP` | Standard Laravel |

#### 3. `barang` (Master Katalog Alat)
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id_barang` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `id_kategori` | `BIGINT UNSIGNED` | FK $\rightarrow$ `kategori.id_kategori` (`ON DELETE RESTRICT`) |
| `nama_barang` | `VARCHAR(150)` | NOT NULL |
| `barcode_pabrik` | `VARCHAR(50)` | NULLABLE, INDEX (EAN/UPC model produk) |
| `merk_model` | `VARCHAR(100)` | NULLABLE |
| `tipe_pelabelan` | `ENUM('unit','boks','bendera')` | NOT NULL, DEFAULT `'unit'` |
| `tarif_sewa_harian` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` (Rp per hari per unit; `0` = gratis/internal) |
| `denda_per_hari` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `5000.00` (Rp denda keterlambatan per hari per unit) |
| `stok_total` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` |
| `stok_tersedia` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` (Disinkronkan dengan `unit_barang`) |
| `deskripsi` | `TEXT` | NULLABLE |
| `created_at`, `updated_at` | `TIMESTAMP` | Standard Laravel |

#### 4. `unit_barang` (Pelacakan Unit Fisik Individual)
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id_unit` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `id_barang` | `BIGINT UNSIGNED` | FK $\rightarrow$ `barang.id_barang` (`ON DELETE CASCADE`) |
| `kode_aset` | `VARCHAR(30)` | UNIQUE, NOT NULL (Format: `CAM-0001`) |
| `nomor_seri` | `VARCHAR(100)` | NULLABLE, INDEX (Serial Number pabrikan/garansi) |
| `lokasi_gudang` | `VARCHAR(100)` | NOT NULL (misal: `Gudang Utama`, `Cabang Selatan`) |
| `kode_rak` | `VARCHAR(30)` | NULLABLE (misal: `RAK-A01`, `ZONA-B2`) |
| `status_unit` | `ENUM('tersedia','dipinjam','rusak','hilang')` | NOT NULL, DEFAULT `'tersedia'` |
| `kondisi_fisik` | `ENUM('baik','rusak ringan','rusak berat')` | NOT NULL, DEFAULT `'baik'` |
| `foto_awal` | `VARCHAR(255)` | NULLABLE (Path storage foto saat uji baca) |
| `deleted_at` | `TIMESTAMP` | NULLABLE (Soft Delete agar riwayat transaksi tetap utuh) |
| `created_at`, `updated_at` | `TIMESTAMP` | Standard Laravel |

#### 5. `penyewaan` (Transaksi Penyewaan)
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id_penyewaan` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `kode_transaksi` | `VARCHAR(30)` | UNIQUE, NOT NULL (misal: `SWA-20261207-001`) |
| `id_penyewa` | `BIGINT UNSIGNED` | FK $\rightarrow$ `users.id` (`ON DELETE RESTRICT`) |
| `id_petugas` | `BIGINT UNSIGNED` | FK $\rightarrow$ `users.id`, NULLABLE (Diisi saat verifikasi) |
| `id_barang` | `BIGINT UNSIGNED` | FK $\rightarrow$ `barang.id_barang` (`ON DELETE RESTRICT`) |
| `jumlah_sewa` | `INT UNSIGNED` | NOT NULL, CHECK (`jumlah_sewa > 0`) |
| `tgl_sewa` | `DATE` | NOT NULL |
| `tgl_kembali_rencana` | `DATE` | NOT NULL |
| `durasi_hari` | `INT UNSIGNED` | NOT NULL, DEFAULT `1` |
| `total_biaya_sewa` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` |
| `status_pembayaran` | `ENUM('belum_bayar','lunas')` | NOT NULL, DEFAULT `'belum_bayar'` |
| `status` | `ENUM('menunggu','disetujui','dikembalikan','ditolak')` | NOT NULL, DEFAULT `'menunggu'` |
| `keperluan` | `TEXT` | NOT NULL |
| `catatan_penolakan` | `TEXT` | NULLABLE (Wajib diisi jika `status = 'ditolak'`) |
| `created_at`, `updated_at` | `TIMESTAMP` | Standard Laravel |

#### 6. `penyewaan_unit` (Pivot Pemetaan Unit Fisik)
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `id_penyewaan` | `BIGINT UNSIGNED` | FK $\rightarrow$ `penyewaan.id_penyewaan` (`ON DELETE CASCADE`) |
| `id_unit` | `BIGINT UNSIGNED` | FK $\rightarrow$ `unit_barang.id_unit` (`ON DELETE RESTRICT`) |
| `kondisi_keluar` | `ENUM('baik','rusak ringan','rusak berat')` | NOT NULL |
| `kondisi_kembali` | `ENUM('baik','rusak ringan','rusak berat')` | NULLABLE (Diisi saat pengembalian) |
| `catatan_unit` | `TEXT` | NULLABLE |
| `created_at`, `updated_at` | `TIMESTAMP` | Standard Laravel |

#### 7. `pengembalian`
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id_pengembalian` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `id_penyewaan` | `BIGINT UNSIGNED` | UNIQUE, FK $\rightarrow$ `penyewaan.id_penyewaan` (`ON DELETE RESTRICT`) |
| `id_petugas` | `BIGINT UNSIGNED` | FK $\rightarrow$ `users.id` (`ON DELETE RESTRICT`) |
| `tgl_kembali` | `DATE` | NOT NULL |
| `hari_terlambat` | `INT UNSIGNED` | NOT NULL, DEFAULT `0` |
| `total_denda` | `DECIMAL(12,2)` | NOT NULL, DEFAULT `0.00` |
| `status_denda` | `ENUM('tidak_ada','belum_lunas','lunas')` | NOT NULL, DEFAULT `'tidak_ada'` |
| `catatan_pengembalian` | `TEXT` | NULLABLE |
| `created_at`, `updated_at` | `TIMESTAMP` | Standard Laravel |

#### 8. `log_aktivitas` (Audit Trail)
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id_log` | `BIGINT UNSIGNED` | PK, Auto Increment |
| `id_user` | `BIGINT UNSIGNED` | FK $\rightarrow$ `users.id` (`ON DELETE SET NULL`), NULLABLE |
| `aksi` | `VARCHAR(100)` | NOT NULL (misal: `PENGAJUAN_SEWA`, `STATUS_DISETUJUI`, `PEMBAYARAN_LUNAS`) |
| `tabel_terkait` | `VARCHAR(50)` | NOT NULL (misal: `penyewaan`, `unit_barang`) |
| `id_referensi` | `BIGINT UNSIGNED` | NOT NULL |
| `deskripsi` | `TEXT` | NOT NULL |
| `ip_address` | `VARCHAR(45)` | NULLABLE |
| `created_at` | `TIMESTAMP` | NOT NULL |

#### 9. `stock_opname` & `stock_opname_detail`
* **`stock_opname`**: `id_opname` (PK), `id_petugas` (FK $\rightarrow$ `users.id`), `lokasi_gudang` (`VARCHAR(100)`), `tgl_opname` (`DATE`), `status` (`ENUM('berjalan','selesai')`), `catatan` (`TEXT`, NULLABLE), `created_at`, `updated_at`.
* **`stock_opname_detail`**: `id` (PK), `id_opname` (FK $\rightarrow$ `stock_opname.id_opname`), `id_unit` (FK $\rightarrow$ `unit_barang.id_unit`), `status_temuan` (`ENUM('cocok','salah_lokasi','hilang')`), `waktu_scan` (`TIMESTAMP`, NULLABLE).

### 5.2 Aturan Sinkronisasi Stok & Integritas Data
1. **Single Source of Truth:** Untuk barang bertipe `unit` dan `bendera`, nilai `barang.stok_tersedia` **wajib selalu sama** dengan `COUNT(unit_barang)` di mana `id_barang = X` AND `status_unit = 'tersedia'` AND `deleted_at IS NULL`.
2. **Database Transaction & Pessimistic Locking:** Setiap proses persetujuan penyewaan (`disetujui`) dan pengembalian (`dikembalikan`) wajib dibungkus dalam `DB::transaction()` menggunakan `lockForUpdate()` pada baris `barang` dan `unit_barang` terkait untuk mencegah *race condition* dan stok negatif.
3. **Auto-Generate Kode Aset:** Menggunakan `lockForUpdate()` pada tabel `kategori` saat melakukan increment `last_sequence` agar tidak pernah terjadi duplikasi `kode_aset` pada request bersamaan.

---

## 6. Sitemap & Panduan Desain UI/UX

### 6.1 Sitemap Aplikasi

```text
/login & /register
/dashboard (Dinamis sesuai Role: Ringkasan KPI Pendapatan, Aset, & Transaksi)
├── [Admin / Owner]
│   ├── /users (Manajemen Pengguna & Verifikasi Identitas Pelanggan)
│   ├── /kategori (Master Kategori Dinamis, Prefiks Kode & Color Picker Hex)
│   ├── /barang (Katalog Alat, Tarif Sewa Harian, Denda & Stok Agregat)
│   ├── /unit-barang (Daftar Unit Fisik, Filter Gudang/Rak, Uji Baca & Foto)
│   ├── /cetak-stiker (Seleksi Batch & Preview Layout PDF Header SEWAALAT)
│   ├── /laporan (Ekspor PDF Pendapatan Sewa, Denda, & Kondisi Aset)
│   └── /log-aktivitas (Audit Trail)
├── [Petugas Operasional]
│   ├── /antrean-penyewaan (Verifikasi Menunggu -> Scan QR Serah Terima & Pembayaran)
│   ├── /pengembalian (Scan QR Pengembalian, Kondisi Fisik & Denda)
│   ├── /stock-opname (Sesi Scan per Lokasi Gudang & Hasil Temuan)
│   └── /scanner (Quick Scan QR untuk Cek Detail Unit Instan)
└── [Penyewa / Pelanggan]
    ├── /katalog (Cari & Filter Alat Tersedia + Info Tarif Harian)
    ├── /penyewaan-saya (Status Aktif, Tenggat Kembali, Tagihan Sewa & Denda)
    └── /ajukan-sewa (Form Pengajuan dengan Kalkulator Estimasi Biaya Real-Time)
```

### 6.2 Panduan Desain Antarmuka Kunci

#### A. Antarmuka Mobile Scanner Petugas (`html5-qrcode`)
* **Layout:** *Full-width viewfinder* di bagian atas (rasio 1:1 atau 4:3) dengan bingkai panduan warna kontras di tengah.
* **Feedback Sensorik:**
  * QR valid: Bunyi *beep* singkat (Web Audio API) + getar (`navigator.vibrate(100)`) + toast hijau (`CAM-0001 Berhasil Ditambahkan`).
  * QR tidak cocok / status bukan `tersedia`: Bunyi *error* + toast merah dengan pesan jelas (`Unit CAM-0001 sedang disewa!`).
* **Kontrol Praktis:** Tombol *toggle* flash/senter, tombol ganti kamera (depan/belakang), serta **input manual fallback** (ketik `CAM-0001`) apabila stiker tergores/kotor.
* **Bottom Sheet:** Daftar unit yang telah terpindai muncul di bagian bawah layar lengkap dengan tombol aksi utama (*sticky bottom CTA*).

#### B. Halaman Generator & Cetak Stiker QR
* **Filter & Seleksi:** Admin dapat memfilter unit berdasarkan `kategori`, `lokasi_gudang`, `kode_rak`, atau tanggal registrasi, lalu memilih unit secara massal.
* **Pemilih Ukuran Label:** Pilihan visual dimensi (`50x25mm`, `30x15mm`, `20x50mm`).
* **Standar Render PDF (`dompdf`):**
  * Menggunakan satuan CSS absolut (`mm`) dengan `@page { margin: 5mm; }` agar hasil cetak presisi 1:1 (*Actual Size*).
  * Header stiker menampilkan teks **`SEWAALAT`**, dan strip warna kategori dirender dinamis menggunakan nilai Hex dari `kategori.kode_warna`.

---

## 7. Kebutuhan Non-Fungsional, Validasi, & Penanganan Edge Cases

### 7.1 Kebutuhan Non-Fungsional (NFR)
* **Performa:** Waktu respon API/Inertia `< 300ms` untuk query standar; pemindaian QR Code terdeteksi dalam `< 1 detik` pada pencahayaan standar gudang.
* **Keamanan:**
  * Wajib HTTPS di lingkungan produksi (syarat mutlak browser untuk akses kamera via `html5-qrcode`).
  * Proteksi CSRF bawaan Laravel + Inertia, sanitasi XSS, dan otorisasi ketat menggunakan Laravel Policy di setiap endpoint.
* **Kompatibilitas:** Mendukung Chrome Android & Safari iOS (Petugas/Penyewa) serta Chrome/Edge/Firefox Desktop (Admin/Penyewa).

### 7.2 Aturan Validasi Ketat (Backend Validation)
1. **Validasi Kuota Penyewa:** Sebelum menyimpan pengajuan baru, hitung `Penyewaan::where('id_penyewa', $userId)->whereIn('status', ['menunggu', 'disetujui'])->count()`. Jika `>= 3`, tolak dengan HTTP 422 dan pesan: *"Anda telah mencapai batas maksimal 3 transaksi penyewaan aktif."*
2. **Validasi Tanggal:** `tgl_kembali_rencana` harus `>= tgl_sewa`.
3. **Validasi Penolakan:** Jika Petugas mengubah status menjadi `ditolak`, `catatan_penolakan` wajib diisi (`required|string|min:5`).
4. **Validasi Kode Warna:** `kategori.kode_warna` wajib mengikuti pola regex Hex (`regex:/^#[0-9A-Fa-f]{6}$/`).

### 7.3 Penanganan Edge Cases

| Skenario Edge Case | Solusi Sistem |
| :--- | :--- |
| **Stiker QR rusak/kotor saat serah terima atau kembali** | Sediakan kolom *Input Manual Kode Aset* di bawah viewfinder kamera. Petugas cukup mengetik `CAM-0001` untuk memproses unit. |
| **Dua Petugas memindai unit yang sama secara bersamaan** | Gunakan `lockForUpdate()` pada `unit_barang`. Transaksi pertama berhasil; transaksi kedua menerima pesan error *"Unit ini baru saja diproses oleh transaksi lain."* |
| **Unit dikembalikan dalam kondisi `rusak berat`** | Transaksi penyewaan berubah menjadi `dikembalikan`, namun `unit_barang.status_unit` diset ke `rusak`. `barang.stok_tersedia` tidak bertambah sampai Admin memperbaiki dan mengembalikan status unit ke `tersedia`. |
| **Penyewa mengembalikan lebih awal dari `tgl_kembali_rencana`** | Selisih hari bernilai negatif $\rightarrow$ sistem menggunakan `max(0, $selisih)`, sehingga `hari_terlambat = 0` dan `total_denda = 0`. |
| **Unit dihapus (dijual/afkir) oleh Admin** | Gunakan *Soft Delete* (`deleted_at`). Kode aset tidak pernah dipakai ulang, dan riwayat transaksi masa lalu tetap menampilkan detail unit tanpa error relasi. |
| **Koneksi internet gudang terputus saat scan Stock Opname** | Simpan daftar kode aset yang baru dipindai sementara di `localStorage` browser Vue, lalu sinkronkan ke server saat koneksi kembali stabil atau tombol "Simpan Hasil" ditekan. |
| **Tarif sewa atau denda barang diubah Admin saat ada transaksi berjalan** | Nilai `total_biaya_sewa` sudah dikunci (*snapshot*) di tabel `penyewaan` saat pengajuan dibuat, sehingga perubahan tarif di master `barang` hanya berlaku untuk transaksi baru. |