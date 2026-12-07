<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\StockOpname;
use App\Models\StockOpnameDetail;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOpnameService
{
    /**
     * Start a new stock opname session for a specific warehouse location.
     */
    public function startSession(User $petugas, string $lokasiGudang, ?string $catatan = null): StockOpname
    {
        return DB::transaction(function () use ($petugas, $lokasiGudang, $catatan): StockOpname {
            $opname = StockOpname::query()->create([
                'id_petugas' => $petugas->id,
                'lokasi_gudang' => trim($lokasiGudang),
                'tgl_opname' => now()->toDateString(),
                'status' => 'berjalan',
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            ]);

            LogAktivitas::query()->create([
                'id_user' => Auth::id() ?? $petugas->id,
                'aksi' => 'MULAI_STOCK_OPNAME',
                'tabel_terkait' => 'stock_opname',
                'id_referensi' => $opname->id_opname,
                'deskripsi' => sprintf(
                    'Sesi stock opname #%d dimulai pada lokasi %s.',
                    $opname->id_opname,
                    $opname->lokasi_gudang,
                ),
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $opname;
        });
    }

    /**
     * Save a batch of scanned asset codes during an active opname session.
     *
     * @param  array<int, string>  $kodeAsets
     * @return array{processed: int, unknown_codes: array<int, string>}
     */
    public function syncScans(StockOpname $opname, array $kodeAsets, ?string $catatan = null): array
    {
        return DB::transaction(function () use ($opname, $kodeAsets, $catatan): array {
            /** @var StockOpname $lockedOpname */
            $lockedOpname = StockOpname::query()
                ->where('id_opname', $opname->id_opname)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOpname->status !== 'berjalan') {
                throw ValidationException::withMessages([
                    'status' => 'Sesi stock opname ini sudah ditutup dan tidak dapat diubah lagi.',
                ]);
            }

            if ($catatan !== null) {
                $trimmed = trim($catatan);
                $lockedOpname->update([
                    'catatan' => $trimmed === '' ? null : $trimmed,
                ]);
            }

            return $this->upsertScannedCodes($lockedOpname, $kodeAsets);
        });
    }

    /**
     * Finalize a stock opname session: sync final scanned codes, classify all
     * unscanned non-borrowed units in the target warehouse as 'hilang', and close session.
     *
     * @param  array<int, string>  $kodeAsets
     */
    public function finalizeSession(StockOpname $opname, array $kodeAsets = [], ?string $catatan = null): StockOpname
    {
        return DB::transaction(function () use ($opname, $kodeAsets, $catatan): StockOpname {
            /** @var StockOpname $lockedOpname */
            $lockedOpname = StockOpname::query()
                ->where('id_opname', $opname->id_opname)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOpname->status !== 'berjalan') {
                throw ValidationException::withMessages([
                    'status' => 'Sesi stock opname ini sudah selesai.',
                ]);
            }

            if ($kodeAsets !== []) {
                $this->upsertScannedCodes($lockedOpname, $kodeAsets);
            }

            $scannedUnitIds = StockOpnameDetail::query()
                ->where('id_opname', $lockedOpname->id_opname)
                ->pluck('id_unit')
                ->all();

            // Mark all active units registered in this warehouse that are NOT currently borrowed
            // and were NOT scanned during the session as 'hilang'.
            $missingUnits = UnitBarang::query()
                ->where('lokasi_gudang', $lockedOpname->lokasi_gudang)
                ->where('status_unit', '!=', 'dipinjam')
                ->when($scannedUnitIds !== [], fn ($q) => $q->whereNotIn('id_unit', $scannedUnitIds))
                ->get(['id_unit']);

            foreach ($missingUnits as $missingUnit) {
                StockOpnameDetail::query()->create([
                    'id_opname' => $lockedOpname->id_opname,
                    'id_unit' => $missingUnit->id_unit,
                    'status_temuan' => 'hilang',
                    'waktu_scan' => null,
                ]);
            }

            $updates = ['status' => 'selesai'];
            if ($catatan !== null) {
                $trimmed = trim($catatan);
                $updates['catatan'] = $trimmed === '' ? null : $trimmed;
            }

            $lockedOpname->update($updates);

            $summary = StockOpnameDetail::query()
                ->where('id_opname', $lockedOpname->id_opname)
                ->select('status_temuan', DB::raw('COUNT(*) as total'))
                ->groupBy('status_temuan')
                ->pluck('total', 'status_temuan');

            LogAktivitas::query()->create([
                'id_user' => Auth::id() ?? $lockedOpname->id_petugas,
                'aksi' => 'SELESAI_STOCK_OPNAME',
                'tabel_terkait' => 'stock_opname',
                'id_referensi' => $lockedOpname->id_opname,
                'deskripsi' => sprintf(
                    'Sesi stock opname #%d (%s) selesai: %d cocok, %d salah lokasi, %d hilang.',
                    $lockedOpname->id_opname,
                    $lockedOpname->lokasi_gudang,
                    (int) ($summary['cocok'] ?? 0),
                    (int) ($summary['salah_lokasi'] ?? 0),
                    (int) ($summary['hilang'] ?? 0),
                ),
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);

            return $lockedOpname->refresh();
        });
    }

    /**
     * @param  array<int, string>  $kodeAsets
     * @return array{processed: int, unknown_codes: array<int, string>}
     */
    private function upsertScannedCodes(StockOpname $opname, array $kodeAsets): array
    {
        $normalizedCodes = array_values(array_unique(array_filter(array_map(
            static fn (string $code): string => strtoupper(trim($code)),
            $kodeAsets,
        ))));

        if ($normalizedCodes === []) {
            return ['processed' => 0, 'unknown_codes' => []];
        }

        $units = UnitBarang::query()
            ->whereIn('kode_aset', $normalizedCodes)
            ->get()
            ->keyBy(fn (UnitBarang $u): string => strtoupper($u->kode_aset));

        $processed = 0;
        $unknownCodes = [];

        foreach ($normalizedCodes as $code) {
            /** @var UnitBarang|null $unit */
            $unit = $units->get($code);

            if ($unit === null) {
                $unknownCodes[] = $code;

                continue;
            }

            $statusTemuan = strcasecmp(trim($unit->lokasi_gudang), trim($opname->lokasi_gudang)) === 0
                ? 'cocok'
                : 'salah_lokasi';

            StockOpnameDetail::query()->updateOrCreate(
                [
                    'id_opname' => $opname->id_opname,
                    'id_unit' => $unit->id_unit,
                ],
                [
                    'status_temuan' => $statusTemuan,
                    'waktu_scan' => now(),
                ],
            );

            $processed++;
        }

        return [
            'processed' => $processed,
            'unknown_codes' => $unknownCodes,
        ];
    }
}
