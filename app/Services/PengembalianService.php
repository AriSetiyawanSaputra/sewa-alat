<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\InspeksiUnit;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PengembalianService
{
    public function __construct(
        private readonly UnitBarangService $unitBarangService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Process rental return (single or multi-item) with pessimistic locking, per-unit condition tracking,
     * automatic late fee calculation, deposit settlement, and stock synchronization.
     *
     * @param  array<string, mixed>  $data
     */
    public function processReturn(Penyewaan $penyewaan, User $petugas, array $data): Pengembalian
    {
        [$pengembalian, $updatedPenyewaan] = DB::transaction(function () use ($penyewaan, $petugas, $data): array {
            /** @var Penyewaan $lockedPenyewaan */
            $lockedPenyewaan = Penyewaan::query()
                ->with('items')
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

            // Aggregate quantities by barang_id (supports multi-item penyewaan_items & legacy Phase 1 rows)
            /** @var array<int, int> $qtyByBarang */
            $qtyByBarang = [];
            if ($lockedPenyewaan->items->isNotEmpty()) {
                foreach ($lockedPenyewaan->items as $item) {
                    $qtyByBarang[$item->barang_id] = ($qtyByBarang[$item->barang_id] ?? 0) + (int) $item->jumlah;
                }
            } else {
                $qtyByBarang[$lockedPenyewaan->id_barang] = (int) $lockedPenyewaan->jumlah_sewa;
            }

            $sortedBarangIds = array_keys($qtyByBarang);
            sort($sortedBarangIds);

            $barangsById = Barang::query()
                ->whereIn('id_barang', $sortedBarangIds)
                ->orderBy('id_barang')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_barang');

            $tglKembaliRencana = Carbon::parse($lockedPenyewaan->tgl_kembali_rencana->toDateString())->startOfDay();
            $tglKembali = Carbon::parse((string) $data['tgl_kembali'])->startOfDay();

            $hariTerlambat = max(0, (int) $tglKembaliRencana->diffInDays($tglKembali, false));
            $totalDenda = 0.0;
            foreach ($qtyByBarang as $barangId => $qty) {
                /** @var Barang $barang */
                $barang = $barangsById->get($barangId);
                $totalDenda = round($totalDenda + ($hariTerlambat * $qty * (float) $barang->denda_per_hari), 2);
            }

            $dendaKerusakan = max(0.0, round((float) ($data['denda_kerusakan'] ?? 0), 2));
            $keteranganDendaKerusakan = is_string($data['keterangan_denda_kerusakan'] ?? null)
                && trim($data['keterangan_denda_kerusakan']) !== ''
                    ? trim($data['keterangan_denda_kerusakan'])
                    : null;

            if (($totalDenda + $dendaKerusakan) <= 0.0) {
                $statusDenda = 'tidak_ada';
            } else {
                $requestedFineStatus = (string) ($data['status_denda'] ?? 'belum_lunas');
                $statusDenda = $requestedFineStatus === 'lunas' ? 'lunas' : 'belum_lunas';
            }

            $borrowedPivots = PenyewaanUnit::query()
                ->where('id_penyewaan', $lockedPenyewaan->id_penyewaan)
                ->lockForUpdate()
                ->get();

            if ($borrowedPivots->isNotEmpty()) {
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

                    // Record Phase 2B after-return inspection (checklist, condition, optional damage photo)
                    $afterFotoPath = null;
                    $uploadedFoto = $entry['foto'] ?? null;
                    if ($uploadedFoto instanceof UploadedFile) {
                        $ext = strtolower($uploadedFoto->getClientOriginalExtension() ?: $uploadedFoto->extension() ?: 'jpg');
                        $filename = 'after_'.$pivot->id.'_'.Str::uuid()->toString().'.'.$ext;
                        $stored = $uploadedFoto->storeAs('inspeksi', $filename, 'public');
                        $afterFotoPath = is_string($stored) ? $stored : null;
                    }

                    $checklist = $this->normalizeChecklist($entry['checklist'] ?? null);
                    $shouldRecordInspection = $checklist !== null
                        || $afterFotoPath !== null
                        || $catatanUnit !== null
                        || $isHilang
                        || $kondisiKembali !== 'baik'
                        || $pivot->inspeksiBefore()->exists();

                    if ($shouldRecordInspection) {
                        InspeksiUnit::query()->updateOrCreate(
                            [
                                'penyewaan_unit_id' => $pivot->id,
                                'tipe' => 'pengembalian',
                            ],
                            [
                                'checklist_kelengkapan' => $checklist,
                                'kondisi' => $isHilang ? 'hilang' : $kondisiKembali,
                                'catatan' => $catatanUnit,
                                'foto_path' => $afterFotoPath,
                                'petugas_id' => $petugas->id,
                            ],
                        );
                    }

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
            }

            foreach ($qtyByBarang as $barangId => $qty) {
                /** @var Barang $barang */
                $barang = $barangsById->get($barangId);
                if (in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
                    $this->unitBarangService->syncBarangStock($barang);
                } else {
                    $barang->update([
                        'stok_tersedia' => min($barang->stok_total, $barang->stok_tersedia + $qty),
                    ]);
                }
            }

            $pengembalian = Pengembalian::query()->create([
                'id_penyewaan' => $lockedPenyewaan->id_penyewaan,
                'id_petugas' => $petugas->id,
                'tgl_kembali' => $tglKembali->toDateString(),
                'hari_terlambat' => $hariTerlambat,
                'total_denda' => $totalDenda,
                'denda_kerusakan' => $dendaKerusakan,
                'keterangan_denda_kerusakan' => $keteranganDendaKerusakan,
                'status_denda' => $statusDenda,
                'catatan_pengembalian' => is_string($data['catatan_pengembalian'] ?? null) && trim($data['catatan_pengembalian']) !== ''
                    ? trim($data['catatan_pengembalian'])
                    : null,
            ]);

            $penyewaanUpdates = [
                'status' => 'dikembalikan',
                'is_overdue' => false,
                'denda_kerusakan' => $dendaKerusakan,
            ];
            if (($data['status_pembayaran'] ?? null) === 'lunas') {
                $penyewaanUpdates['status_pembayaran'] = 'lunas';
            }

            if (
                $lockedPenyewaan->jenis_jaminan !== 'tanpa_jaminan'
                && isset($data['status_deposit'])
                && in_array($data['status_deposit'], ['ditahan', 'dikembalikan', 'dipotong_denda'], true)
            ) {
                $penyewaanUpdates['status_deposit'] = $data['status_deposit'];
            }

            $lockedPenyewaan->update($penyewaanUpdates);

            return [$pengembalian, $lockedPenyewaan->refresh()];
        });

        $this->notificationService->notifyReturnCompleted($updatedPenyewaan, $pengembalian);

        return $pengembalian;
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

            if (((float) $locked->total_denda + (float) $locked->denda_kerusakan) <= 0.0) {
                throw ValidationException::withMessages([
                    'status_denda' => 'Transaksi ini tidak memiliki denda keterlambatan maupun kerusakan.',
                ]);
            }

            $locked->update([
                'status_denda' => 'lunas',
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @return list<array{item: string, ada: bool}>|null
     */
    private function normalizeChecklist(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $result = [];
        foreach ($raw as $entry) {
            if (! is_array($entry) || ! isset($entry['item']) || ! is_string($entry['item'])) {
                continue;
            }
            $label = trim($entry['item']);
            if ($label !== '') {
                $result[] = [
                    'item' => $label,
                    'ada' => (bool) ($entry['ada'] ?? false),
                ];
            }
        }

        return $result !== [] ? $result : null;
    }
}
