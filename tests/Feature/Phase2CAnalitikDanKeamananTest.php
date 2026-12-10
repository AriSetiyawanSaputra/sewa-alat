<?php

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\MaintenanceLog;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\MaintenanceService;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\RateLimiter;

function createPhase2CFixtures(): array
{
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create([
        'no_whatsapp' => '081234567890',
    ]);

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
        'tarif_sewa_harian' => 300000,
        'denda_per_hari' => 50000,
        'stok_total' => 2,
        'stok_tersedia' => 2,
    ]);

    $unit1 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0001',
        'lokasi_gudang' => 'Gudang Utama',
        'kode_rak' => 'RAK-A01',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    $unit2 = UnitBarang::query()->create([
        'id_barang' => $barang->id_barang,
        'kode_aset' => 'CAM-0002',
        'lokasi_gudang' => 'Gudang Cabang',
        'kode_rak' => 'RAK-B02',
        'status_unit' => 'tersedia',
        'kondisi_fisik' => 'baik',
    ]);

    return compact('admin', 'petugas', 'penyewa', 'kategori', 'barang', 'unit1', 'unit2');
}

test('maintenance workflow transitions unit status between perawatan and tersedia, rejects borrowed units, and computes accurate unit ROI', function () {
    $ctx = createPhase2CFixtures();

    // Create a completed rental on unit1 worth Rp 900.000
    $rental = Penyewaan::query()->create([
        'kode_transaksi' => 'SWA-ROI-001',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-11-01',
        'tgl_kembali_rencana' => '2026-11-04',
        'durasi_hari' => 3,
        'total_biaya_sewa' => 900000,
        'status_pembayaran' => 'lunas',
        'status' => 'dikembalikan',
        'keperluan' => 'Syuting iklan',
    ]);

    PenyewaanUnit::query()->create([
        'id_penyewaan' => $rental->id_penyewaan,
        'id_unit' => $ctx['unit1']->id_unit,
        'kondisi_keluar' => 'baik',
        'kondisi_kembali' => 'baik',
    ]);

    // Non-admins receive 403
    foreach ([$ctx['petugas'], $ctx['penyewa']] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->get(route('admin.maintenance.index'))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->post(route('admin.maintenance.store'), [
                'unit_barang_id' => $ctx['unit1']->id_unit,
                'tanggal_masuk' => '2026-12-01',
                'jenis_kerusakan' => 'Sensor cleaning',
            ])
            ->assertForbidden();
    }

    // Borrowed unit2 cannot enter maintenance
    $ctx['unit2']->update(['status_unit' => 'dipinjam']);
    $this->actingAs($ctx['admin'])
        ->post(route('admin.maintenance.store'), [
            'unit_barang_id' => $ctx['unit2']->id_unit,
            'tanggal_masuk' => '2026-12-01',
            'jenis_kerusakan' => 'Servis rutin',
            'status' => 'dalam_servis',
        ])
        ->assertSessionHasErrors('unit_barang_id');
    $ctx['unit2']->update(['status_unit' => 'tersedia']);

    // Starting maintenance on unit1 moves it to `perawatan` and decrements stok_tersedia (2 -> 1)
    $this->actingAs($ctx['admin'])
        ->post(route('admin.maintenance.store'), [
            'unit_barang_id' => $ctx['unit1']->id_unit,
            'tanggal_masuk' => '2026-12-01',
            'jenis_kerusakan' => 'Kalibrasi autofokus',
            'vendor' => 'Sony Care',
            'biaya' => 200000,
            'status' => 'dalam_servis',
        ])
        ->assertRedirect(route('admin.maintenance.index'));

    $log = MaintenanceLog::query()->firstOrFail();
    expect($ctx['unit1']->refresh()->status_unit)->toBe('perawatan');
    expect($ctx['barang']->refresh()->stok_tersedia)->toBe(1);
    expect(app(AvailabilityService::class)->getUsableStock($ctx['barang']))->toBe(1);
    expect(LogAktivitas::query()->where('aksi', 'MAINTENANCE_DICATAT')->exists())->toBeTrue();

    // Completing maintenance restores unit1 to `tersedia` & `baik`, resyncs stock (1 -> 2), updates final cost
    $this->actingAs($ctx['admin'])
        ->patch(route('admin.maintenance.complete', $log), [
            'tanggal_selesai' => '2026-12-03',
            'biaya' => 250000,
            'catatan' => 'Autofokus kembali presisi.',
        ])
        ->assertRedirect();

    expect($log->refresh()->status)->toBe('selesai');
    expect($log->biaya)->toBe('250000.00');
    expect($ctx['unit1']->refresh()->status_unit)->toBe('tersedia');
    expect($ctx['unit1']->kondisi_fisik)->toBe('baik');
    expect($ctx['barang']->refresh()->stok_tersedia)->toBe(2);
    expect(LogAktivitas::query()->where('aksi', 'MAINTENANCE_SELESAI')->exists())->toBeTrue();

    // Verify Owner ROI calculation: Revenue 900.000 - Maintenance 250.000 = Margin 650.000
    $roi = app(MaintenanceService::class)->buildUnitRoiAnalytics();
    $unit1Roi = collect($roi['rows'])->firstWhere('id_unit', $ctx['unit1']->id_unit);
    expect($unit1Roi)->not->toBeNull();
    expect($unit1Roi['pendapatan_sewa'])->toBe(900000.0);
    expect($unit1Roi['biaya_servis'])->toBe(250000.0);
    expect($unit1Roi['margin_bersih'])->toBe(650000.0);
});

test('CSV exports respect filters with UTF-8 BOM and pure-PHP SQL backup enforces admin RBAC and logs audit trail', function () {
    $ctx = createPhase2CFixtures();

    $rental = Penyewaan::query()->create([
        'kode_transaksi' => 'SWA-CSV-001',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => '2026-12-05',
        'tgl_kembali_rencana' => '2026-12-06',
        'durasi_hari' => 1,
        'total_biaya_sewa' => 300000,
        'denda_kerusakan' => 100000,
        'status_pembayaran' => 'lunas',
        'status' => 'dikembalikan',
        'keperluan' => 'Dokumentasi',
    ]);

    Pengembalian::query()->create([
        'id_penyewaan' => $rental->id_penyewaan,
        'id_petugas' => $ctx['petugas']->id,
        'tgl_kembali' => '2026-12-08',
        'hari_terlambat' => 2,
        'total_denda' => 100000,
        'denda_kerusakan' => 100000,
        'keterangan_denda_kerusakan' => 'Tutup lensa hilang',
        'status_denda' => 'lunas',
    ]);

    MaintenanceLog::query()->create([
        'unit_barang_id' => $ctx['unit1']->id_unit,
        'tanggal_masuk' => '2026-12-05',
        'tanggal_selesai' => '2026-12-06',
        'jenis_kerusakan' => 'Servis tombol shutter',
        'vendor' => 'Teknisi Resmi',
        'biaya' => 180000,
        'status' => 'selesai',
        'created_by' => $ctx['admin']->id,
    ]);

    // Non-admins receive 403 on CSV exports & SQL backup
    foreach ([$ctx['petugas'], $ctx['penyewa']] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->get(route('admin.laporan.pendapatan-sewa.csv'))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->get(route('admin.backup.download'))
            ->assertForbidden();
    }

    // 1. Pendapatan Sewa CSV
    $pendapatanCsv = $this->actingAs($ctx['admin'])
        ->get(route('admin.laporan.pendapatan-sewa.csv', ['tgl_mulai' => '2026-12-01', 'tgl_selesai' => '2026-12-10']));
    $pendapatanCsv->assertOk();
    expect((string) $pendapatanCsv->headers->get('content-type'))->toContain('text/csv');
    $pendapatanBody = $pendapatanCsv->streamedContent();
    expect($pendapatanBody)->toStartWith("\xEF\xBB\xBF")
        ->toContain('SWA-CSV-001');

    // 2. Denda CSV
    $dendaCsv = $this->actingAs($ctx['admin'])
        ->get(route('admin.laporan.denda.csv', ['status_denda' => 'lunas']));
    $dendaCsv->assertOk();
    expect($dendaCsv->streamedContent())->toContain('SWA-CSV-001')->toContain('Tutup lensa hilang');

    // 3. Inventaris Aset CSV with lokasi filter
    $asetCsv = $this->actingAs($ctx['admin'])
        ->get(route('admin.laporan.inventaris-aset.csv', ['lokasi_gudang' => 'Gudang Cabang']));
    $asetCsv->assertOk();
    expect($asetCsv->streamedContent())
        ->toContain('CAM-0002')
        ->not->toContain('CAM-0001');

    // 4. Maintenance CSV
    $maintCsv = $this->actingAs($ctx['admin'])
        ->get(route('admin.laporan.maintenance.csv', ['status' => 'selesai']));
    $maintCsv->assertOk();
    expect($maintCsv->streamedContent())->toContain('Servis tombol shutter');

    // 5. Pure-PHP PDO Backup SQL download
    $backupRes = $this->actingAs($ctx['admin'])
        ->get(route('admin.backup.download'));
    $backupRes->assertOk();
    expect((string) $backupRes->headers->get('content-type'))->toContain('application/sql');
    expect((string) $backupRes->headers->get('content-disposition'))->toContain('.sql');

    $sqlDump = $backupRes->streamedContent();
    expect($sqlDump)
        ->toContain('SewaAlat Pure-PHP PDO Database Backup')
        ->toContain('SET FOREIGN_KEY_CHECKS = 0;')
        ->toContain('DROP TABLE IF EXISTS `users`;')
        ->toContain('INSERT INTO `barang`')
        ->toContain('SET FOREIGN_KEY_CHECKS = 1;');

    expect(LogAktivitas::query()->where('aksi', 'UNDUH_BACKUP_SQL')->exists())->toBeTrue();
});

test('demo login respects APP_DEMO_MODE guard, rate limiter returns 429, and overdue cron command is idempotent', function () {
    $this->seed(UserSeeder::class);
    $ctx = createPhase2CFixtures();

    // 1. APP_DEMO_MODE=false blocks POST /demo-login with HTTP 403
    config(['app.demo_mode' => false]);
    $this->post(route('demo-login'), ['role' => 'admin'])
        ->assertForbidden();
    $this->assertGuest();

    // 2. APP_DEMO_MODE=true allows POST /demo-login & authenticates cleanly
    config(['app.demo_mode' => true]);
    $this->post(route('demo-login'), ['role' => 'penyewa'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
    expect(auth()->user()?->email)->toBe('penyewa@sewaalat.test');
    auth()->logout();

    // 3. Rate limiter on database-backup (5/min) returns HTTP 429 on 6th request
    RateLimiter::clear('user:'.$ctx['admin']->id);
    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($ctx['admin'])
            ->get(route('admin.backup.download'))
            ->assertOk();
    }
    $this->actingAs($ctx['admin'])
        ->get(route('admin.backup.download'))
        ->assertStatus(429);

    // 4. Overdue Cron Command (`sewa:cek-keterlambatan`) detects overdue rental & is strictly idempotent on same day
    $overdueRental = Penyewaan::query()->create([
        'kode_transaksi' => 'SWA-CRON-OVERDUE-1',
        'id_penyewa' => $ctx['penyewa']->id,
        'id_petugas' => $ctx['petugas']->id,
        'id_barang' => $ctx['barang']->id_barang,
        'jumlah_sewa' => 1,
        'tgl_sewa' => now()->subDays(5)->toDateString(),
        'tgl_kembali_rencana' => now()->subDays(2)->toDateString(),
        'durasi_hari' => 3,
        'total_biaya_sewa' => 900000,
        'status_pembayaran' => 'lunas',
        'status' => 'disetujui',
        'is_overdue' => false,
        'keperluan' => 'Pengujian cron keterlambatan',
    ]);

    expect($ctx['penyewa']->unreadNotifications()->count())->toBe(0);
    expect($ctx['petugas']->unreadNotifications()->count())->toBe(0);

    // First run -> marks is_overdue=true & sends 1 notification each
    Artisan::call('sewa:cek-keterlambatan');

    expect($overdueRental->refresh()->is_overdue)->toBeTrue();
    expect($overdueRental->overdue_notified_date?->toDateString())->toBe(now()->toDateString());
    expect($ctx['penyewa']->unreadNotifications()->count())->toBe(1);
    expect($ctx['petugas']->unreadNotifications()->count())->toBe(1);

    // Second run on the SAME day -> idempotent, ZERO duplicate notifications!
    Artisan::call('sewa:cek-keterlambatan');

    expect($ctx['penyewa']->unreadNotifications()->count())->toBe(1);
    expect($ctx['petugas']->unreadNotifications()->count())->toBe(1);
});
