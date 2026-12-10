<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\PaketBundling;
use App\Models\Penyewaan;
use App\Models\PenyewaanItem;
use App\Models\UnitBarang;
use Carbon\Carbon;

class AvailabilityService
{
    /**
     * Count usable fleet units for a given Barang, excluding rusak, hilang, perawatan, and soft-deleted units.
     */
    public function getUsableStock(Barang $barang): int
    {
        if (in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
            return UnitBarang::query()
                ->where('id_barang', $barang->id_barang)
                ->whereIn('status_unit', ['tersedia', 'dipinjam'])
                ->count();
        }

        return max(0, (int) $barang->stok_total);
    }

    /**
     * Calculate available quantity for a Barang within [tglMulai, tglSelesai]
     * using overlap rule: existing_start <= request_end AND existing_end >= request_start.
     *
     * @return array{
     *     id_barang: int,
     *     nama_barang: string,
     *     tgl_mulai: string,
     *     tgl_selesai: string,
     *     usable_stock: int,
     *     booked_qty: int,
     *     available_qty: int,
     *     is_available: bool,
     *     booked_ranges: array<int, array{kode_transaksi: string, tgl_sewa: string, tgl_kembali_rencana: string, jumlah: int, status: string}>,
     * }
     */
    public function getBarangAvailability(
        Barang $barang,
        string $tglMulai,
        string $tglSelesai,
        ?int $excludePenyewaanId = null,
    ): array {
        $start = Carbon::parse($tglMulai)->toDateString();
        $end = Carbon::parse($tglSelesai)->toDateString();

        $usableStock = $this->getUsableStock($barang);
        $bookedQty = $this->countBookedQuantity($barang->id_barang, $start, $end, $excludePenyewaanId);

        // Account for any manually-marked dipinjam units (or boks deductions) not backed by an active penyewaan when range covers today
        $today = now()->toDateString();
        if ($start <= $today && $end >= $today) {
            $trackedApprovedToday = $this->countApprovedQuantityForDate($barang->id_barang, $today, $excludePenyewaanId);

            if (in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
                $physicallyBorrowed = UnitBarang::query()
                    ->where('id_barang', $barang->id_barang)
                    ->where('status_unit', 'dipinjam')
                    ->count();
                $untrackedBorrowed = max(0, $physicallyBorrowed - $trackedApprovedToday);
                $bookedQty += $untrackedBorrowed;
            } else {
                $physicallyUnavailable = max(0, (int) $barang->stok_total - (int) $barang->stok_tersedia);
                $untrackedUnavailable = max(0, $physicallyUnavailable - $trackedApprovedToday);
                $bookedQty += $untrackedUnavailable;
            }
        }

        $availableQty = max(0, $usableStock - $bookedQty);

        return [
            'id_barang' => $barang->id_barang,
            'nama_barang' => $barang->nama_barang,
            'tgl_mulai' => $start,
            'tgl_selesai' => $end,
            'usable_stock' => $usableStock,
            'booked_qty' => $bookedQty,
            'available_qty' => $availableQty,
            'is_available' => $availableQty > 0,
            'booked_ranges' => $this->getUpcomingBookedRanges($barang->id_barang, $excludePenyewaanId),
        ];
    }

    /**
     * Calculate maximum bookable quantity for a PaketBundling on [tglMulai, tglSelesai].
     *
     * @return array{
     *     id_paket: int,
     *     nama_paket: string,
     *     available_qty: int,
     *     is_available: bool,
     * }
     */
    public function getPaketAvailability(
        PaketBundling $paket,
        string $tglMulai,
        string $tglSelesai,
    ): array {
        $paket->loadMissing('items.barang');

        if ($paket->items->isEmpty()) {
            return [
                'id_paket' => $paket->id_paket,
                'nama_paket' => $paket->nama_paket,
                'available_qty' => 0,
                'is_available' => false,
            ];
        }

        $minPackages = PHP_INT_MAX;
        foreach ($paket->items as $item) {
            if ($item->barang === null || $item->jumlah <= 0) {
                $minPackages = 0;
                break;
            }

            $avail = $this->getBarangAvailability($item->barang, $tglMulai, $tglSelesai);
            $possible = intdiv($avail['available_qty'], $item->jumlah);
            $minPackages = min($minPackages, $possible);
        }

        $availableQty = $minPackages === PHP_INT_MAX ? 0 : max(0, $minPackages);

        return [
            'id_paket' => $paket->id_paket,
            'nama_paket' => $paket->nama_paket,
            'available_qty' => $availableQty,
            'is_available' => $availableQty > 0,
        ];
    }

    /**
     * Count booked units for a barang across overlapping active (menunggu/disetujui) rentals.
     */
    private function countBookedQuantity(
        int $barangId,
        string $start,
        string $end,
        ?int $excludePenyewaanId = null,
    ): int {
        $fromItems = (int) PenyewaanItem::query()
            ->where('barang_id', $barangId)
            ->whereHas('penyewaan', function ($q) use ($start, $end, $excludePenyewaanId): void {
                $q->whereIn('status', ['menunggu', 'disetujui'])
                    ->whereDate('tgl_sewa', '<=', $end)
                    ->whereDate('tgl_kembali_rencana', '>=', $start)
                    ->when($excludePenyewaanId !== null, fn ($sub) => $sub->where('id_penyewaan', '!=', $excludePenyewaanId));
            })
            ->sum('jumlah');

        // Fallback for legacy single-item rentals without penyewaan_items rows
        $fromLegacy = (int) Penyewaan::query()
            ->where('id_barang', $barangId)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->whereDate('tgl_sewa', '<=', $end)
            ->whereDate('tgl_kembali_rencana', '>=', $start)
            ->whereDoesntHave('items')
            ->when($excludePenyewaanId !== null, fn ($q) => $q->where('id_penyewaan', '!=', $excludePenyewaanId))
            ->sum('jumlah_sewa');

        return $fromItems + $fromLegacy;
    }

    private function countApprovedQuantityForDate(
        int $barangId,
        string $date,
        ?int $excludePenyewaanId = null,
    ): int {
        $fromItems = (int) PenyewaanItem::query()
            ->where('barang_id', $barangId)
            ->whereHas('penyewaan', function ($q) use ($date, $excludePenyewaanId): void {
                $q->where('status', 'disetujui')
                    ->whereDate('tgl_sewa', '<=', $date)
                    ->whereDate('tgl_kembali_rencana', '>=', $date)
                    ->when($excludePenyewaanId !== null, fn ($sub) => $sub->where('id_penyewaan', '!=', $excludePenyewaanId));
            })
            ->sum('jumlah');

        $fromLegacy = (int) Penyewaan::query()
            ->where('id_barang', $barangId)
            ->where('status', 'disetujui')
            ->whereDate('tgl_sewa', '<=', $date)
            ->whereDate('tgl_kembali_rencana', '>=', $date)
            ->whereDoesntHave('items')
            ->when($excludePenyewaanId !== null, fn ($q) => $q->where('id_penyewaan', '!=', $excludePenyewaanId))
            ->sum('jumlah_sewa');

        return $fromItems + $fromLegacy;
    }

    /**
     * Fetch upcoming active booking ranges for display on availability calendars.
     *
     * @return array<int, array{kode_transaksi: string, tgl_sewa: string, tgl_kembali_rencana: string, jumlah: int, status: string}>
     */
    private function getUpcomingBookedRanges(int $barangId, ?int $excludePenyewaanId = null): array
    {
        $today = now()->toDateString();

        $itemRows = PenyewaanItem::query()
            ->with('penyewaan:id_penyewaan,kode_transaksi,tgl_sewa,tgl_kembali_rencana,status')
            ->where('barang_id', $barangId)
            ->whereHas('penyewaan', function ($q) use ($today, $excludePenyewaanId): void {
                $q->whereIn('status', ['menunggu', 'disetujui'])
                    ->whereDate('tgl_kembali_rencana', '>=', $today)
                    ->when($excludePenyewaanId !== null, fn ($sub) => $sub->where('id_penyewaan', '!=', $excludePenyewaanId));
            })
            ->get();

        $grouped = [];
        foreach ($itemRows as $row) {
            if ($row->penyewaan === null) {
                continue;
            }
            $pid = $row->penyewaan->id_penyewaan;
            if (! isset($grouped[$pid])) {
                $grouped[$pid] = [
                    'kode_transaksi' => $row->penyewaan->kode_transaksi,
                    'tgl_sewa' => $row->penyewaan->tgl_sewa->toDateString(),
                    'tgl_kembali_rencana' => $row->penyewaan->tgl_kembali_rencana->toDateString(),
                    'jumlah' => 0,
                    'status' => $row->penyewaan->status,
                ];
            }
            $grouped[$pid]['jumlah'] += (int) $row->jumlah;
        }

        $legacyRows = Penyewaan::query()
            ->where('id_barang', $barangId)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->whereDate('tgl_kembali_rencana', '>=', $today)
            ->whereDoesntHave('items')
            ->when($excludePenyewaanId !== null, fn ($q) => $q->where('id_penyewaan', '!=', $excludePenyewaanId))
            ->get(['id_penyewaan', 'kode_transaksi', 'tgl_sewa', 'tgl_kembali_rencana', 'jumlah_sewa', 'status']);

        foreach ($legacyRows as $row) {
            $grouped[$row->id_penyewaan] = [
                'kode_transaksi' => $row->kode_transaksi,
                'tgl_sewa' => $row->tgl_sewa->toDateString(),
                'tgl_kembali_rencana' => $row->tgl_kembali_rencana->toDateString(),
                'jumlah' => (int) $row->jumlah_sewa,
                'status' => $row->status,
            ];
        }

        usort($grouped, static fn (array $a, array $b): int => strcmp($a['tgl_sewa'], $b['tgl_sewa']));

        return array_values($grouped);
    }
}
