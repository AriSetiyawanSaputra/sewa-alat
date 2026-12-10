<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\MaintenanceLog;
use App\Models\PenyewaanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceService
{
    public function __construct(
        private readonly UnitBarangService $unitBarangService,
    ) {}

    /**
     * Record a new asset maintenance log (defaults to `dalam_servis`), rejecting units currently borrowed or lost.
     * Automatically transitions `unit_barang.status_unit` to `perawatan` and resyncs `barang.stok_tersedia` when in service.
     *
     * @param  array<string, mixed>  $data
     */
    public function createLog(array $data, User $actor): MaintenanceLog
    {
        return DB::transaction(function () use ($data, $actor): MaintenanceLog {
            /** @var UnitBarang $unit */
            $unit = UnitBarang::query()
                ->where('id_unit', (int) $data['unit_barang_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($unit->status_unit, ['dipinjam', 'hilang'], true)) {
                throw ValidationException::withMessages([
                    'unit_barang_id' => "Unit {$unit->kode_aset} tidak dapat masuk perawatan karena sedang berstatus {$unit->status_unit}.",
                ]);
            }

            $status = in_array((string) ($data['status'] ?? 'dalam_servis'), ['dijadwalkan', 'dalam_servis', 'selesai'], true)
                ? (string) ($data['status'] ?? 'dalam_servis')
                : 'dalam_servis';

            $hasActiveService = MaintenanceLog::query()
                ->where('unit_barang_id', $unit->id_unit)
                ->where('status', 'dalam_servis')
                ->lockForUpdate()
                ->exists();

            if ($status === 'dalam_servis' && $hasActiveService) {
                throw ValidationException::withMessages([
                    'unit_barang_id' => "Unit {$unit->kode_aset} masih memiliki sesi servis aktif yang belum diselesaikan.",
                ]);
            }

            /** @var Barang $barang */
            $barang = Barang::query()
                ->where('id_barang', $unit->id_barang)
                ->lockForUpdate()
                ->firstOrFail();

            $log = MaintenanceLog::query()->create([
                'unit_barang_id' => $unit->id_unit,
                'tanggal_masuk' => (string) $data['tanggal_masuk'],
                'tanggal_selesai' => $status === 'selesai'
                    ? (string) ($data['tanggal_selesai'] ?? now()->toDateString())
                    : null,
                'jenis_kerusakan' => trim((string) $data['jenis_kerusakan']),
                'vendor' => is_string($data['vendor'] ?? null) && trim($data['vendor']) !== ''
                    ? trim($data['vendor'])
                    : null,
                'biaya' => max(0.0, round((float) ($data['biaya'] ?? 0), 2)),
                'status' => $status,
                'catatan' => is_string($data['catatan'] ?? null) && trim($data['catatan']) !== ''
                    ? trim($data['catatan'])
                    : null,
                'created_by' => $actor->id,
            ]);

            if ($status === 'dalam_servis') {
                $unit->update(['status_unit' => 'perawatan']);
                $this->unitBarangService->syncBarangStock($barang);
            } elseif ($status === 'selesai') {
                $unit->update([
                    'status_unit' => 'tersedia',
                    'kondisi_fisik' => 'baik',
                ]);
                $this->unitBarangService->syncBarangStock($barang);
            }

            return $log->load('unit.barang.kategori');
        });
    }

    /**
     * Transition a scheduled maintenance log into active service (`dalam_servis`) and lock the unit as `perawatan`.
     */
    public function startLog(MaintenanceLog $log): MaintenanceLog
    {
        return DB::transaction(function () use ($log): MaintenanceLog {
            /** @var MaintenanceLog $lockedLog */
            $lockedLog = MaintenanceLog::query()
                ->where('id', $log->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLog->status !== 'dijadwalkan') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya log perawatan berstatus dijadwalkan yang dapat dimulai.',
                ]);
            }

            /** @var UnitBarang $unit */
            $unit = UnitBarang::query()
                ->where('id_unit', $lockedLog->unit_barang_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($unit->status_unit, ['dipinjam', 'hilang'], true)) {
                throw ValidationException::withMessages([
                    'status' => "Unit {$unit->kode_aset} sedang berstatus {$unit->status_unit} sehingga belum dapat masuk servis.",
                ]);
            }

            /** @var Barang $barang */
            $barang = Barang::query()
                ->where('id_barang', $unit->id_barang)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedLog->update(['status' => 'dalam_servis']);
            $unit->update(['status_unit' => 'perawatan']);
            $this->unitBarangService->syncBarangStock($barang);

            return $lockedLog->refresh();
        });
    }

    /**
     * Complete a maintenance log, record final cost & completion date, restore unit to `tersedia`/`baik`, and sync stock.
     *
     * @param  array<string, mixed>  $data
     */
    public function completeLog(MaintenanceLog $log, array $data): MaintenanceLog
    {
        return DB::transaction(function () use ($log, $data): MaintenanceLog {
            /** @var MaintenanceLog $lockedLog */
            $lockedLog = MaintenanceLog::query()
                ->where('id', $log->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLog->status === 'selesai') {
                throw ValidationException::withMessages([
                    'status' => 'Log perawatan ini sudah berstatus selesai.',
                ]);
            }

            /** @var UnitBarang $unit */
            $unit = UnitBarang::query()
                ->where('id_unit', $lockedLog->unit_barang_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Barang $barang */
            $barang = Barang::query()
                ->where('id_barang', $unit->id_barang)
                ->lockForUpdate()
                ->firstOrFail();

            $finalBiaya = array_key_exists('biaya', $data) && $data['biaya'] !== null
                ? max(0.0, round((float) $data['biaya'], 2))
                : (float) $lockedLog->biaya;

            $finalCatatan = array_key_exists('catatan', $data) && is_string($data['catatan']) && trim($data['catatan']) !== ''
                ? trim($data['catatan'])
                : $lockedLog->catatan;

            $lockedLog->update([
                'status' => 'selesai',
                'tanggal_selesai' => (string) ($data['tanggal_selesai'] ?? now()->toDateString()),
                'biaya' => $finalBiaya,
                'catatan' => $finalCatatan,
            ]);

            $unit->update([
                'status_unit' => 'tersedia',
                'kondisi_fisik' => 'baik',
            ]);
            $this->unitBarangService->syncBarangStock($barang);

            return $lockedLog->refresh()->load('unit.barang.kategori');
        });
    }

    /**
     * Compute owner profitability / ROI analytics per physical unit:
     * Total Rental Revenue vs Total Maintenance Cost, service frequency, and net margin.
     *
     * @return array{
     *     rows: list<array{
     *         id_unit: int,
     *         kode_aset: string,
     *         nama_barang: string,
     *         kode_kategori: string,
     *         kode_warna: string,
     *         lokasi_gudang: string,
     *         status_unit: string,
     *         frekuensi_sewa: int,
     *         pendapatan_sewa: float,
     *         frekuensi_servis: int,
     *         biaya_servis: float,
     *         margin_bersih: float,
     *         roi_persen: float|null,
     *     }>,
     *     totals: array{
     *         total_pendapatan: float,
     *         total_biaya_servis: float,
     *         total_margin_bersih: float,
     *         total_servis: int,
     *     }
     * }
     */
    public function buildUnitRoiAnalytics(): array
    {
        $units = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang,tarif_sewa_harian',
                'barang.kategori:id_kategori,kode_kategori,kode_warna',
            ])
            ->orderBy('kode_aset')
            ->get();

        // Pre-aggregate maintenance cost & frequency per unit
        $maintenanceAgg = MaintenanceLog::query()
            ->select(
                'unit_barang_id',
                DB::raw('COUNT(*) as frekuensi_servis'),
                DB::raw('SUM(biaya) as total_biaya'),
            )
            ->groupBy('unit_barang_id')
            ->get()
            ->keyBy('unit_barang_id');

        // Compute per-unit rental revenue from non-rejected penyewaan_unit records
        $rentalPivots = PenyewaanUnit::query()
            ->with([
                'penyewaan:id_penyewaan,status,durasi_hari,jumlah_sewa,total_biaya_sewa',
                'penyewaan.items:id,penyewaan_id,barang_id,jumlah,subtotal',
                'unit:id_unit,id_barang',
            ])
            ->whereHas('penyewaan', fn ($q) => $q->where('status', '!=', 'ditolak'))
            ->get();

        /** @var array<int, float> $revenueByUnit */
        $revenueByUnit = [];
        /** @var array<int, int> $rentalCountByUnit */
        $rentalCountByUnit = [];

        foreach ($rentalPivots as $pivot) {
            $penyewaan = $pivot->penyewaan;
            if ($penyewaan === null) {
                continue;
            }

            $unitShare = 0.0;
            $barangId = $pivot->unit?->id_barang;

            if ($barangId !== null && $penyewaan->items->isNotEmpty()) {
                $matchingItems = $penyewaan->items->where('barang_id', $barangId);
                $matchedQty = (int) $matchingItems->sum('jumlah');
                $matchedSubtotal = (float) $matchingItems->sum('subtotal');

                if ($matchedQty > 0) {
                    $unitShare = round($matchedSubtotal / $matchedQty, 2);
                }
            }

            if ($unitShare <= 0.0) {
                $divisor = max(1, (int) $penyewaan->jumlah_sewa);
                $unitShare = round((float) $penyewaan->total_biaya_sewa / $divisor, 2);
            }

            $revenueByUnit[$pivot->id_unit] = round(($revenueByUnit[$pivot->id_unit] ?? 0.0) + $unitShare, 2);
            $rentalCountByUnit[$pivot->id_unit] = ($rentalCountByUnit[$pivot->id_unit] ?? 0) + 1;
        }

        $rows = [];
        $totalPendapatan = 0.0;
        $totalBiayaServis = 0.0;
        $totalServis = 0;

        foreach ($units as $unit) {
            $pendapatan = $revenueByUnit[$unit->id_unit] ?? 0.0;
            $frekSewa = $rentalCountByUnit[$unit->id_unit] ?? 0;

            $maint = $maintenanceAgg->get($unit->id_unit);
            $biayaServis = $maint !== null ? round((float) $maint->total_biaya, 2) : 0.0;
            $frekServis = $maint !== null ? (int) $maint->frekuensi_servis : 0;

            if ($pendapatan <= 0.0 && $biayaServis <= 0.0 && $unit->status_unit !== 'perawatan') {
                continue;
            }

            $margin = round($pendapatan - $biayaServis, 2);
            $roiPersen = $biayaServis > 0.0
                ? round(($margin / $biayaServis) * 100, 1)
                : null;

            $totalPendapatan = round($totalPendapatan + $pendapatan, 2);
            $totalBiayaServis = round($totalBiayaServis + $biayaServis, 2);
            $totalServis += $frekServis;

            $rows[] = [
                'id_unit' => $unit->id_unit,
                'kode_aset' => $unit->kode_aset,
                'nama_barang' => $unit->barang?->nama_barang ?? '-',
                'kode_kategori' => $unit->barang?->kategori?->kode_kategori ?? '-',
                'kode_warna' => $unit->barang?->kategori?->kode_warna ?? '#2563EB',
                'lokasi_gudang' => $unit->lokasi_gudang,
                'status_unit' => $unit->status_unit,
                'frekuensi_sewa' => $frekSewa,
                'pendapatan_sewa' => $pendapatan,
                'frekuensi_servis' => $frekServis,
                'biaya_servis' => $biayaServis,
                'margin_bersih' => $margin,
                'roi_persen' => $roiPersen,
            ];
        }

        usort($rows, fn (array $a, array $b): int => ($b['biaya_servis'] <=> $a['biaya_servis']) ?: ($b['pendapatan_sewa'] <=> $a['pendapatan_sewa']));

        return [
            'rows' => $rows,
            'totals' => [
                'total_pendapatan' => $totalPendapatan,
                'total_biaya_servis' => $totalBiayaServis,
                'total_margin_bersih' => round($totalPendapatan - $totalBiayaServis, 2),
                'total_servis' => $totalServis,
            ],
        ];
    }
}
