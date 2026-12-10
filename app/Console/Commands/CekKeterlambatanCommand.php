<?php

namespace App\Console\Commands;

use App\Models\Penyewaan;
use App\Models\User;
use App\Notifications\SewaNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CekKeterlambatanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sewa:cek-keterlambatan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tandai transaksi aktif melewati tenggat kembali sebagai terlambat dan kirim notifikasi in-app secara idempoten (cPanel Cron Job).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = now()->toDateString();

        $overdueRentals = Penyewaan::query()
            ->with(['penyewa', 'barang:id_barang,nama_barang'])
            ->where('status', 'disetujui')
            ->whereDate('tgl_kembali_rencana', '<', $today)
            ->get();

        if ($overdueRentals->isEmpty()) {
            $this->info('Tidak ada transaksi aktif yang melewati tenggat pengembalian.');

            return self::SUCCESS;
        }

        $staffRecipients = User::query()
            ->whereIn('role', ['admin', 'petugas'])
            ->where('is_active', true)
            ->get();

        $markedCount = 0;
        $notifiedCount = 0;

        foreach ($overdueRentals as $rental) {
            if (! $rental->is_overdue) {
                $rental->updateQuietly(['is_overdue' => true]);
                $markedCount++;
            }

            $lastNotifiedDate = $rental->overdue_notified_date?->toDateString();
            if ($lastNotifiedDate === $today) {
                // Idempotent: already notified today for this rental
                continue;
            }

            $tenggat = Carbon::parse($rental->tgl_kembali_rencana->toDateString())->startOfDay();
            $hariTerlambat = max(1, (int) $tenggat->diffInDays(now()->startOfDay(), false));
            $penyewaName = $rental->penyewa?->name ?? 'Penyewa';

            // Notify penyewa synchronously
            if ($rental->penyewa !== null) {
                $rental->penyewa->notify(new SewaNotification(
                    title: 'Peringatan Keterlambatan Pengembalian',
                    message: "Transaksi {$rental->kode_transaksi} telah melewati tenggat ({$tenggat->format('d/m/Y')}) selama {$hariTerlambat} hari. Segera kembalikan alat ke gudang.",
                    category: 'pengembalian',
                    url: route('penyewa.penyewaan.index'),
                    meta: [
                        'id_penyewaan' => $rental->id_penyewaan,
                        'kode_transaksi' => $rental->kode_transaksi,
                        'hari_terlambat' => $hariTerlambat,
                    ],
                ));
            }

            // Notify active petugas & admin synchronously
            foreach ($staffRecipients as $staff) {
                $url = $staff->isPetugas()
                    ? route('petugas.pengembalian.show', $rental->id_penyewaan)
                    : route('dashboard');

                $staff->notify(new SewaNotification(
                    title: 'Transaksi Terlambat Kembali',
                    message: "{$rental->kode_transaksi} ({$penyewaName}) terlambat {$hariTerlambat} hari dari tenggat {$tenggat->format('d/m/Y')}.",
                    category: 'pengembalian',
                    url: $url,
                    meta: [
                        'id_penyewaan' => $rental->id_penyewaan,
                        'kode_transaksi' => $rental->kode_transaksi,
                        'hari_terlambat' => $hariTerlambat,
                    ],
                ));
            }

            $rental->updateQuietly([
                'is_overdue' => true,
                'overdue_notified_date' => $today,
            ]);
            $notifiedCount++;
        }

        $this->info("Selesai: {$overdueRentals->count()} transaksi terlambat ditemukan ({$markedCount} baru ditandai, {$notifiedCount} notifikasi dikirim hari ini).");

        return self::SUCCESS;
    }
}
