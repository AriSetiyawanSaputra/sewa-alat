<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Penyewaan;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenyewaanService
{
    public const MAX_ACTIVE_RENTALS = 3;

    public function __construct(
        private readonly UnitBarangService $unitBarangService,
    ) {}

    /**
     * Create a new rental request with strict active quota check (max 3),
     * stock availability check, and locked financial snapshot.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $penyewa, array $data): Penyewaan
    {
        return DB::transaction(function () use ($penyewa, $data): Penyewaan {
            $activeCount = Penyewaan::query()
                ->where('id_penyewa', $penyewa->id)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->lockForUpdate()
                ->count();

            if ($activeCount >= self::MAX_ACTIVE_RENTALS) {
                throw ValidationException::withMessages([
                    'kuota' => 'Anda telah mencapai batas maksimal 3 transaksi penyewaan aktif.',
                ]);
            }

            /** @var Barang $barang */
            $barang = Barang::query()
                ->where('id_barang', (int) $data['id_barang'])
                ->lockForUpdate()
                ->firstOrFail();

            $jumlahSewa = (int) $data['jumlah_sewa'];

            if ($jumlahSewa > $barang->stok_tersedia) {
                throw ValidationException::withMessages([
                    'jumlah_sewa' => "Stok tersedia untuk {$barang->nama_barang} hanya {$barang->stok_tersedia} unit.",
                ]);
            }

            $tglSewa = Carbon::parse((string) $data['tgl_sewa'])->startOfDay();
            $tglKembaliRencana = Carbon::parse((string) $data['tgl_kembali_rencana'])->startOfDay();

            $durasiHari = max(1, (int) $tglSewa->diffInDays($tglKembaliRencana));
            $totalBiayaSewa = round($durasiHari * $jumlahSewa * (float) $barang->tarif_sewa_harian, 2);

            $kodeTransaksi = $this->generateKodeTransaksi();

            return Penyewaan::query()->create([
                'kode_transaksi' => $kodeTransaksi,
                'id_penyewa' => $penyewa->id,
                'id_petugas' => null,
                'id_barang' => $barang->id_barang,
                'jumlah_sewa' => $jumlahSewa,
                'tgl_sewa' => $tglSewa->toDateString(),
                'tgl_kembali_rencana' => $tglKembaliRencana->toDateString(),
                'durasi_hari' => $durasiHari,
                'total_biaya_sewa' => $totalBiayaSewa,
                'status_pembayaran' => 'belum_bayar',
                'status' => 'menunggu',
                'keperluan' => trim((string) $data['keperluan']),
                'catatan_penolakan' => null,
            ]);
        });
    }

    /**
     * Approve a pending rental request and hand over scanned physical units.
     *
     * @param  array<int, int|string>  $unitIds
     */
    public function approve(
        Penyewaan $penyewaan,
        User $petugas,
        array $unitIds,
        string $statusPembayaran = 'belum_bayar',
    ): Penyewaan {
        return DB::transaction(function () use ($penyewaan, $petugas, $unitIds, $statusPembayaran): Penyewaan {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus menunggu yang dapat disetujui.',
                ]);
            }

            /** @var Barang $barang */
            $barang = Barang::query()
                ->where('id_barang', $lockedPenyewaan->id_barang)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
                $uniqueUnitIds = array_values(array_unique(array_map('intval', $unitIds)));

                if (count($uniqueUnitIds) !== $lockedPenyewaan->jumlah_sewa) {
                    throw ValidationException::withMessages([
                        'unit_ids' => "Jumlah unit fisik yang dipindai harus tepat {$lockedPenyewaan->jumlah_sewa} unit.",
                    ]);
                }

                $units = UnitBarang::query()
                    ->whereIn('id_unit', $uniqueUnitIds)
                    ->lockForUpdate()
                    ->get();

                if ($units->count() !== $lockedPenyewaan->jumlah_sewa) {
                    throw ValidationException::withMessages([
                        'unit_ids' => 'Sebagian unit yang dipilih tidak ditemukan atau telah dihapus.',
                    ]);
                }

                foreach ($units as $unit) {
                    if ($unit->id_barang !== $barang->id_barang) {
                        throw ValidationException::withMessages([
                            'unit_ids' => "Unit {$unit->kode_aset} tidak sesuai dengan barang {$barang->nama_barang}.",
                        ]);
                    }

                    if ($unit->status_unit !== 'tersedia') {
                        throw ValidationException::withMessages([
                            'unit_ids' => "Unit {$unit->kode_aset} sedang tidak tersedia (status: {$unit->status_unit}) atau baru saja diproses oleh transaksi lain.",
                        ]);
                    }
                }

                foreach ($units as $unit) {
                    PenyewaanUnit::query()->create([
                        'id_penyewaan' => $lockedPenyewaan->id_penyewaan,
                        'id_unit' => $unit->id_unit,
                        'kondisi_keluar' => $unit->kondisi_fisik,
                        'kondisi_kembali' => null,
                        'catatan_unit' => null,
                    ]);

                    $unit->update([
                        'status_unit' => 'dipinjam',
                    ]);
                }

                $this->unitBarangService->syncBarangStock($barang);
            } else {
                if ($barang->stok_tersedia < $lockedPenyewaan->jumlah_sewa) {
                    throw ValidationException::withMessages([
                        'unit_ids' => "Stok tersedia untuk {$barang->nama_barang} tidak mencukupi ({$barang->stok_tersedia} tersisa).",
                    ]);
                }

                $barang->update([
                    'stok_tersedia' => max(0, $barang->stok_tersedia - $lockedPenyewaan->jumlah_sewa),
                ]);
            }

            $lockedPenyewaan->update([
                'id_petugas' => $petugas->id,
                'status' => 'disetujui',
                'status_pembayaran' => in_array($statusPembayaran, ['belum_bayar', 'lunas'], true) ? $statusPembayaran : 'belum_bayar',
            ]);

            return $lockedPenyewaan->refresh();
        });
    }

    /**
     * Reject a pending rental request with a mandatory rejection reason.
     */
    public function reject(Penyewaan $penyewaan, User $petugas, string $catatanPenolakan): Penyewaan
    {
        return DB::transaction(function () use ($penyewaan, $petugas, $catatanPenolakan): Penyewaan {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan berstatus menunggu yang dapat ditolak.',
                ]);
            }

            $lockedPenyewaan->update([
                'id_petugas' => $petugas->id,
                'status' => 'ditolak',
                'catatan_penolakan' => trim($catatanPenolakan),
            ]);

            return $lockedPenyewaan->refresh();
        });
    }

    /**
     * Update rental payment status (belum_bayar / lunas).
     */
    public function updatePaymentStatus(Penyewaan $penyewaan, string $statusPembayaran): Penyewaan
    {
        return DB::transaction(function () use ($penyewaan, $statusPembayaran): Penyewaan {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status === 'ditolak') {
                throw ValidationException::withMessages([
                    'status_pembayaran' => 'Transaksi yang sudah ditolak tidak dapat diubah status pembayarannya.',
                ]);
            }

            $lockedPenyewaan->update([
                'status_pembayaran' => $statusPembayaran,
            ]);

            return $lockedPenyewaan->refresh();
        });
    }

    private function generateKodeTransaksi(): string
    {
        $datePrefix = 'SWA-'.now()->format('Ymd').'-';

        $latest = Penyewaan::query()
            ->where('kode_transaksi', 'like', $datePrefix.'%')
            ->orderByDesc('id_penyewaan')
            ->lockForUpdate()
            ->value('kode_transaksi');

        $nextNumber = 1;
        if (is_string($latest)) {
            $suffix = substr($latest, strlen($datePrefix));
            if (ctype_digit($suffix)) {
                $nextNumber = ((int) $suffix) + 1;
            }
        }

        return $datePrefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
