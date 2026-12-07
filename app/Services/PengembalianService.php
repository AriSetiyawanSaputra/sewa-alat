<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengembalianService
{
    public function __construct(
        private readonly UnitBarangService $unitBarangService,
    ) {}

    /**
     * Process rental return with pessimistic locking, per-unit condition tracking,
     * automatic late fee calculation, and stock synchronization.
     *
     * @param  array<string, mixed>  $data
     */
    public function processReturn(Penyewaan $penyewaan, User $petugas, array $data): Pengembalian
    {
        return DB::transaction(function () use ($penyewaan, $petugas, $data): Pengembalian {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->where('id_penyewaan', $penyewaan->id_penyewaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya transaksi berstatus disetujui (sedang disewa) yang dapat diproses pengembaliannya.',
                ]);
            }

            if ($lockedPenyewaan->pengembalian()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengembalian untuk transaksi ini sudah pernah dicatat.',
                ]);
            }

            /** @var Barang $barang */
            $barang = Barang::query()
                ->where('id_barang', $lockedPenyewaan->id_barang)
                ->lockForUpdate()
                ->firstOrFail();

            $tglKembaliRencana = Carbon::parse($lockedPenyewaan->tgl_kembali_rencana->toDateString())->startOfDay();
            $tglKembali = Carbon::parse((string) $data['tgl_kembali'])->startOfDay();

            $hariTerlambat = max(0, (int) $tglKembaliRencana->diffInDays($tglKembali, false));
            $totalDenda = round($hariTerlambat * $lockedPenyewaan->jumlah_sewa * (float) $barang->denda_per_hari, 2);

            if ($totalDenda <= 0.0) {
                $statusDenda = 'tidak_ada';
            } else {
                $requestedFineStatus = (string) ($data['status_denda'] ?? 'belum_lunas');
                $statusDenda = $requestedFineStatus === 'lunas' ? 'lunas' : 'belum_lunas';
            }

            if (in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
                $borrowedPivots = PenyewaanUnit::query()
                    ->where('id_penyewaan', $lockedPenyewaan->id_penyewaan)
                    ->lockForUpdate()
                    ->get();

                /** @var array<int, array<string, mixed>> $submittedUnits */
                $submittedUnits = is_array($data['units'] ?? null) ? $data['units'] : [];
                $submittedByUnitId = [];
                foreach ($submittedUnits as $row) {
                    $submittedByUnitId[(int) $row['id_unit']] = $row;
                }

                $unitIds = $borrowedPivots->pluck('id_unit')->all();
                $lockedUnits = UnitBarang::query()
                    ->whereIn('id_unit', $unitIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_unit');

                foreach ($borrowedPivots as $pivot) {
                    if (! isset($submittedByUnitId[$pivot->id_unit])) {
                        throw ValidationException::withMessages([
                            'units' => 'Seluruh unit fisik yang dipinjam wajib dicatat kondisi pengembaliannya.',
                        ]);
                    }

                    $entry = $submittedByUnitId[$pivot->id_unit];
                    $kondisiKembali = (string) $entry['kondisi_kembali'];
                    $isHilang = (bool) ($entry['is_hilang'] ?? false);
                    $catatanUnit = is_string($entry['catatan_unit'] ?? null) && trim($entry['catatan_unit']) !== ''
                        ? trim($entry['catatan_unit'])
                        : null;

                    $pivot->update([
                        'kondisi_kembali' => $kondisiKembali,
                        'catatan_unit' => $catatanUnit,
                    ]);

                    /** @var UnitBarang|null $unit */
                    $unit = $lockedUnits->get($pivot->id_unit);
                    if ($unit !== null) {
                        if ($isHilang) {
                            $unit->update([
                                'status_unit' => 'hilang',
                                'kondisi_fisik' => $kondisiKembali,
                            ]);
                        } elseif ($kondisiKembali === 'rusak berat') {
                            $unit->update([
                                'status_unit' => 'rusak',
                                'kondisi_fisik' => 'rusak berat',
                            ]);
                        } else {
                            $unit->update([
                                'status_unit' => 'tersedia',
                                'kondisi_fisik' => $kondisiKembali,
                            ]);
                        }
                    }
                }

                $this->unitBarangService->syncBarangStock($barang);
            } else {
                $barang->update([
                    'stok_tersedia' => min($barang->stok_total, $barang->stok_tersedia + $lockedPenyewaan->jumlah_sewa),
                ]);
            }

            $pengembalian = Pengembalian::query()->create([
                'id_penyewaan' => $lockedPenyewaan->id_penyewaan,
                'id_petugas' => $petugas->id,
                'tgl_kembali' => $tglKembali->toDateString(),
                'hari_terlambat' => $hariTerlambat,
                'total_denda' => $totalDenda,
                'status_denda' => $statusDenda,
                'catatan_pengembalian' => is_string($data['catatan_pengembalian'] ?? null) && trim($data['catatan_pengembalian']) !== ''
                    ? trim($data['catatan_pengembalian'])
                    : null,
            ]);

            $penyewaanUpdates = ['status' => 'dikembalikan'];
            if (($data['status_pembayaran'] ?? null) === 'lunas') {
                $penyewaanUpdates['status_pembayaran'] = 'lunas';
            }

            $lockedPenyewaan->update($penyewaanUpdates);

            return $pengembalian;
        });
    }

    /**
     * Mark an unpaid return fine as paid (lunas).
     */
    public function markFinePaid(Pengembalian $pengembalian): Pengembalian
    {
        return DB::transaction(function () use ($pengembalian): Pengembalian {
            /** @var Pengembalian $locked */
            $locked = Pengembalian::query()
                ->where('id_pengembalian', $pengembalian->id_pengembalian)
                ->lockForUpdate()
                ->firstOrFail();

            if ((float) $locked->total_denda <= 0.0) {
                throw ValidationException::withMessages([
                    'status_denda' => 'Transaksi ini tidak memiliki denda keterlambatan.',
                ]);
            }

            $locked->update([
                'status_denda' => 'lunas',
            ]);

            return $locked->refresh();
        });
    }
}
