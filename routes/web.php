<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\PaketBundlingController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StikerQrController;
use App\Http\Controllers\Admin\UnitBarangController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KycController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Penyewa\KatalogController;
use App\Http\Controllers\Penyewa\PenyewaanController;
use App\Http\Controllers\Petugas\AntreanPenyewaanController;
use App\Http\Controllers\Petugas\LaporanPetugasController;
use App\Http\Controllers\Petugas\PengembalianController;
use App\Http\Controllers\Petugas\ScannerController;
use App\Http\Controllers\Petugas\StockOpnameController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\StrukTransaksiController;
use App\Http\Controllers\TransaksiPembayaranController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicCatalogController::class, 'index'])->name('home');
Route::get('katalog/{barang}/ketersediaan', [AvailabilityController::class, 'barang'])->name('katalog.ketersediaan');
Route::post('demo-login', [DemoLoginController::class, 'store'])
    ->middleware(['guest', 'throttle:demo-login'])
    ->name('demo-login');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('private-files/bukti-bayar/{penyewaan}', [PrivateFileController::class, 'buktiBayar'])
        ->name('private-files.bukti-bayar');
    Route::get('private-files/kyc/{user}', [PrivateFileController::class, 'kyc'])
        ->name('private-files.kyc');
    Route::post('kyc/submit', [KycController::class, 'submit'])
        ->middleware('throttle:private-uploads')
        ->name('kyc.submit');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::post('notifications/{notificationId}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
});

Route::middleware(['auth', 'verified', 'role:admin,petugas,penyewa'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware(['auth', 'verified', 'role:petugas,admin'])->group(function () {
    Route::get('struk/{penyewaan}', [StrukTransaksiController::class, 'show'])->name('struk.show');
    Route::post('transaksi/{penyewaan}/verifikasi-bayar', [TransaksiPembayaranController::class, 'verifyBuktiBayar'])
        ->name('transaksi.verifikasi-bayar');
    Route::patch('transaksi/{penyewaan}/deposit', [TransaksiPembayaranController::class, 'updateDeposit'])
        ->name('transaksi.deposit');
    Route::post('kyc/{user}/review', [KycController::class, 'review'])
        ->name('kyc.review');
});

Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('admin.users.index');
    Route::post('users', [UserController::class, 'store'])->name('admin.users.store');
    Route::put('users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggle-active');
    Route::patch('users/{user}/blacklist', [KycController::class, 'updateBlacklist'])->name('admin.users.blacklist');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');

    Route::get('kategori', [KategoriController::class, 'index'])->name('admin.kategori.index');
    Route::post('kategori', [KategoriController::class, 'store'])->name('admin.kategori.store');
    Route::put('kategori/{kategori}', [KategoriController::class, 'update'])->name('admin.kategori.update');
    Route::delete('kategori/{kategori}', [KategoriController::class, 'destroy'])->name('admin.kategori.destroy');

    Route::get('barang', [BarangController::class, 'index'])->name('admin.barang.index');
    Route::post('barang', [BarangController::class, 'store'])->name('admin.barang.store');
    Route::put('barang/{barang}', [BarangController::class, 'update'])->name('admin.barang.update');
    Route::delete('barang/{barang}', [BarangController::class, 'destroy'])->name('admin.barang.destroy');

    Route::get('unit-barang', [UnitBarangController::class, 'index'])->name('admin.unit-barang.index');
    Route::post('unit-barang', [UnitBarangController::class, 'store'])->name('admin.unit-barang.store');
    Route::put('unit-barang/{unitBarang}', [UnitBarangController::class, 'update'])->name('admin.unit-barang.update');
    Route::delete('unit-barang/{unitBarang}', [UnitBarangController::class, 'destroy'])->name('admin.unit-barang.destroy');

    Route::get('cetak-stiker', [StikerQrController::class, 'index'])->name('admin.cetak-stiker.index');
    Route::get('cetak-stiker/export', [StikerQrController::class, 'exportPdf'])->name('admin.cetak-stiker.export');

    Route::get('laporan', [LaporanController::class, 'index'])->name('admin.laporan.index');
    Route::get('laporan/pendapatan-sewa', [LaporanController::class, 'pendapatanSewa'])->name('admin.laporan.pendapatan-sewa');
    Route::get('laporan/pendapatan-sewa/csv', [LaporanController::class, 'pendapatanSewaCsv'])->name('admin.laporan.pendapatan-sewa.csv');
    Route::get('laporan/denda', [LaporanController::class, 'denda'])->name('admin.laporan.denda');
    Route::get('laporan/denda/csv', [LaporanController::class, 'dendaCsv'])->name('admin.laporan.denda.csv');
    Route::get('laporan/inventaris-aset', [LaporanController::class, 'inventarisAset'])->name('admin.laporan.inventaris-aset');
    Route::get('laporan/inventaris-aset/csv', [LaporanController::class, 'inventarisAsetCsv'])->name('admin.laporan.inventaris-aset.csv');
    Route::get('laporan/maintenance/csv', [LaporanController::class, 'maintenanceCsv'])->name('admin.laporan.maintenance.csv');
    Route::get('laporan/berita-acara-opname/{stockOpname}', [LaporanController::class, 'beritaAcaraOpname'])->name('admin.laporan.berita-acara-opname');

    Route::get('maintenance', [MaintenanceController::class, 'index'])->name('admin.maintenance.index');
    Route::post('maintenance', [MaintenanceController::class, 'store'])->name('admin.maintenance.store');
    Route::patch('maintenance/{maintenanceLog}/start', [MaintenanceController::class, 'start'])->name('admin.maintenance.start');
    Route::patch('maintenance/{maintenanceLog}/complete', [MaintenanceController::class, 'complete'])->name('admin.maintenance.complete');

    Route::get('admin/backup/download', [BackupController::class, 'download'])
        ->middleware('throttle:database-backup')
        ->name('admin.backup.download');

    Route::get('log-aktivitas', [LogAktivitasController::class, 'index'])->name('admin.log-aktivitas.index');

    Route::get('pengaturan', [SettingController::class, 'index'])->name('admin.settings.index');
    Route::post('pengaturan', [SettingController::class, 'update'])->name('admin.settings.update');

    Route::get('paket-bundling', [PaketBundlingController::class, 'index'])->name('admin.paket-bundling.index');
    Route::post('paket-bundling', [PaketBundlingController::class, 'store'])->name('admin.paket-bundling.store');
    Route::put('paket-bundling/{paketBundling}', [PaketBundlingController::class, 'update'])->name('admin.paket-bundling.update');
    Route::delete('paket-bundling/{paketBundling}', [PaketBundlingController::class, 'destroy'])->name('admin.paket-bundling.destroy');
});

Route::middleware(['auth', 'verified', 'role:petugas'])->group(function () {
    Route::get('antrean-penyewaan', [AntreanPenyewaanController::class, 'index'])->name('petugas.antrean.index');
    Route::get('antrean-penyewaan/{penyewaan}', [AntreanPenyewaanController::class, 'show'])->name('petugas.antrean.show');
    Route::post('antrean-penyewaan/{penyewaan}/approve', [AntreanPenyewaanController::class, 'approve'])->name('petugas.antrean.approve');
    Route::post('antrean-penyewaan/{penyewaan}/reject', [AntreanPenyewaanController::class, 'reject'])->name('petugas.antrean.reject');
    Route::patch('antrean-penyewaan/{penyewaan}/payment', [AntreanPenyewaanController::class, 'updatePayment'])->name('petugas.antrean.payment');

    Route::get('pengembalian', [PengembalianController::class, 'index'])->name('petugas.pengembalian.index');
    Route::get('pengembalian/{penyewaan}', [PengembalianController::class, 'show'])->name('petugas.pengembalian.show');
    Route::post('pengembalian/{penyewaan}', [PengembalianController::class, 'store'])->name('petugas.pengembalian.store');
    Route::patch('pengembalian/{pengembalian}/lunas-denda', [PengembalianController::class, 'markFinePaid'])->name('petugas.pengembalian.lunas-denda');

    Route::get('scanner', [ScannerController::class, 'index'])->name('petugas.scanner.index');
    Route::get('petugas/unit-lookup/{kode_aset}', [ScannerController::class, 'lookup'])->name('petugas.unit-lookup');

    Route::get('stock-opname', [StockOpnameController::class, 'index'])->name('petugas.stock-opname.index');
    Route::post('stock-opname', [StockOpnameController::class, 'store'])->name('petugas.stock-opname.store');
    Route::get('stock-opname/{stockOpname}', [StockOpnameController::class, 'show'])->name('petugas.stock-opname.show');
    Route::post('stock-opname/{stockOpname}/sync', [StockOpnameController::class, 'sync'])->name('petugas.stock-opname.sync');
    Route::post('stock-opname/{stockOpname}/finalize', [StockOpnameController::class, 'finalize'])->name('petugas.stock-opname.finalize');
    Route::get('stock-opname/{stockOpname}/pdf', [StockOpnameController::class, 'exportPdf'])->name('petugas.stock-opname.pdf');

    Route::get('petugas/laporan', [LaporanPetugasController::class, 'index'])->name('petugas.laporan.index');
    Route::get('petugas/laporan/pdf', [LaporanPetugasController::class, 'exportPdf'])->name('petugas.laporan.pdf');
});

Route::middleware(['auth', 'verified', 'role:penyewa'])->group(function () {
    Route::get('katalog', [KatalogController::class, 'index'])->name('penyewa.katalog.index');
    Route::get('penyewaan-saya', [PenyewaanController::class, 'index'])->name('penyewa.penyewaan.index');
    Route::get('ajukan-sewa', [PenyewaanController::class, 'create'])->name('penyewa.penyewaan.create');
    Route::post('ajukan-sewa', [PenyewaanController::class, 'store'])
        ->middleware('throttle:rental-checkout')
        ->name('penyewa.penyewaan.store');
    Route::post('penyewaan-saya/{penyewaan}/bukti-bayar', [PenyewaanController::class, 'uploadBuktiBayar'])
        ->middleware('throttle:private-uploads')
        ->name('penyewa.penyewaan.bukti-bayar');
});

require __DIR__.'/settings.php';
