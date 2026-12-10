<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\MaintenanceLog;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\UnitBarang;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    /**
     * Stream Excel-friendly UTF-8 BOM CSV for Rental Revenue Report.
     *
     * @param  array{tgl_mulai?: string|null, tgl_selesai?: string|null}  $filters
     */
    public function exportPendapatanSewaCsv(array $filters, ?User $actor = null): StreamedResponse
    {
        $tglMulai = $filters['tgl_mulai'] ?? null;
        $tglSelesai = $filters['tgl_selesai'] ?? null;

        $rows = Penyewaan::query()
            ->with([
                'penyewa:id,name,email,no_hp,no_whatsapp',
                'barang:id_barang,nama_barang',
                'items.barang:id_barang,nama_barang',
                'pengembalian:id_pengembalian,id_penyewaan,total_denda,denda_kerusakan,status_denda',
            ])
            ->where('status', '!=', 'ditolak')
            ->when(is_string($tglMulai) && $tglMulai !== '', fn ($q) => $q->whereDate('tgl_sewa', '>=', $tglMulai))
            ->when(is_string($tglSelesai) && $tglSelesai !== '', fn ($q) => $q->whereDate('tgl_sewa', '<=', $tglSelesai))
            ->orderByDesc('tgl_sewa')
            ->orderByDesc('id_penyewaan')
            ->get();

        $this->logExport('EKSPOR_CSV_PENDAPATAN', 'penyewaan', "Ekspor CSV Laporan Pendapatan Sewa ({$rows->count()} baris).", $actor);

        $filename = sprintf('laporan-pendapatan-sewa-%s.csv', now()->format('Ymd-His'));

        return $this->streamCsv($filename, [
            'Kode Transaksi',
            'Tanggal Sewa',
            'Tenggat Kembali',
            'Durasi (Hari)',
            'Penyewa',
            'Daftar Alat',
            'Total Unit',
            'Metode Bayar',
            'Status Pembayaran',
            'Status Transaksi',
            'Biaya Sewa (Rp)',
            'Denda Keterlambatan (Rp)',
            'Denda Kerusakan (Rp)',
            'Total Keseluruhan (Rp)',
        ], function ($handle) use ($rows): void {
            foreach ($rows as $row) {
                $daftarAlat = $row->items->isNotEmpty()
                    ? $row->items->map(fn ($i): string => ($i->barang?->nama_barang ?? 'Alat')." ({$i->jumlah}x)")->implode('; ')
                    : ($row->barang?->nama_barang ?? '-');

                $biayaSewa = (float) $row->total_biaya_sewa;
                $dendaTelat = (float) ($row->pengembalian?->total_denda ?? 0);
                $dendaKerusakan = (float) ($row->pengembalian?->denda_kerusakan ?? $row->denda_kerusakan ?? 0);

                fputcsv($handle, [
                    $row->kode_transaksi,
                    $row->tgl_sewa->toDateString(),
                    $row->tgl_kembali_rencana->toDateString(),
                    $row->durasi_hari,
                    $row->penyewa?->name ?? '-',
                    $daftarAlat,
                    $row->jumlah_sewa,
                    strtoupper((string) ($row->metode_pembayaran ?? 'tunai')),
                    $row->status_pembayaran,
                    $row->status,
                    number_format($biayaSewa, 2, '.', ''),
                    number_format($dendaTelat, 2, '.', ''),
                    number_format($dendaKerusakan, 2, '.', ''),
                    number_format($biayaSewa + $dendaTelat + $dendaKerusakan, 2, '.', ''),
                ]);
            }
        });
    }

    /**
     * Stream Excel-friendly UTF-8 BOM CSV for Late & Damage Fines Report.
     *
     * @param  array{tgl_mulai?: string|null, tgl_selesai?: string|null, status_denda?: string|null}  $filters
     */
    public function exportDendaCsv(array $filters, ?User $actor = null): StreamedResponse
    {
        $tglMulai = $filters['tgl_mulai'] ?? null;
        $tglSelesai = $filters['tgl_selesai'] ?? null;
        $statusDenda = $filters['status_denda'] ?? null;

        $rows = Pengembalian::query()
            ->with([
                'penyewaan:id_penyewaan,kode_transaksi,id_penyewa,id_barang,jumlah_sewa,tgl_kembali_rencana',
                'penyewaan.penyewa:id,name,no_hp,no_whatsapp',
                'penyewaan.barang:id_barang,nama_barang',
                'petugas:id,name',
            ])
            ->where(function ($query): void {
                $query->where('total_denda', '>', 0)
                    ->orWhere('denda_kerusakan', '>', 0);
            })
            ->when(is_string($tglMulai) && $tglMulai !== '', fn ($q) => $q->whereDate('tgl_kembali', '>=', $tglMulai))
            ->when(is_string($tglSelesai) && $tglSelesai !== '', fn ($q) => $q->whereDate('tgl_kembali', '<=', $tglSelesai))
            ->when(is_string($statusDenda) && $statusDenda !== '', fn ($q) => $q->where('status_denda', $statusDenda))
            ->orderByDesc('tgl_kembali')
            ->get();

        $this->logExport('EKSPOR_CSV_DENDA', 'pengembalian', "Ekspor CSV Laporan Denda ({$rows->count()} kasus).", $actor);

        $filename = sprintf('laporan-denda-%s.csv', now()->format('Ymd-His'));

        return $this->streamCsv($filename, [
            'Kode Transaksi',
            'Penyewa',
            'Barang Utama',
            'Tenggat Rencana',
            'Tanggal Kembali',
            'Hari Terlambat',
            'Denda Keterlambatan (Rp)',
            'Denda Kerusakan (Rp)',
            'Total Denda (Rp)',
            'Status Denda',
            'Keterangan Kerusakan',
            'Petugas',
        ], function ($handle) use ($rows): void {
            foreach ($rows as $row) {
                $dendaTelat = (float) $row->total_denda;
                $dendaKerusakan = (float) $row->denda_kerusakan;

                fputcsv($handle, [
                    $row->penyewaan?->kode_transaksi ?? '-',
                    $row->penyewaan?->penyewa?->name ?? '-',
                    $row->penyewaan?->barang?->nama_barang ?? '-',
                    $row->penyewaan?->tgl_kembali_rencana?->toDateString() ?? '-',
                    $row->tgl_kembali->toDateString(),
                    $row->hari_terlambat,
                    number_format($dendaTelat, 2, '.', ''),
                    number_format($dendaKerusakan, 2, '.', ''),
                    number_format($dendaTelat + $dendaKerusakan, 2, '.', ''),
                    $row->status_denda,
                    $row->keterangan_denda_kerusakan ?? '-',
                    $row->petugas?->name ?? '-',
                ]);
            }
        });
    }

    /**
     * Stream Excel-friendly UTF-8 BOM CSV for Asset Inventory & Condition Report.
     *
     * @param  array{lokasi_gudang?: string|null, id_kategori?: int|string|null, status_unit?: string|null}  $filters
     */
    public function exportInventarisAsetCsv(array $filters, ?User $actor = null): StreamedResponse
    {
        $lokasiGudang = $filters['lokasi_gudang'] ?? null;
        $idKategori = $filters['id_kategori'] ?? null;
        $statusUnit = $filters['status_unit'] ?? null;

        $rows = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang,merk_model,tarif_sewa_harian',
                'barang.kategori:id_kategori,kode_kategori,nama_kategori',
            ])
            ->when(is_string($lokasiGudang) && $lokasiGudang !== '', fn ($q) => $q->where('lokasi_gudang', $lokasiGudang))
            ->when($idKategori !== null && $idKategori !== '', fn ($q) => $q->whereHas('barang', fn ($bq) => $bq->where('id_kategori', (int) $idKategori)))
            ->when(is_string($statusUnit) && $statusUnit !== '', fn ($q) => $q->where('status_unit', $statusUnit))
            ->orderBy('lokasi_gudang')
            ->orderBy('kode_aset')
            ->get();

        $this->logExport('EKSPOR_CSV_INVENTARIS', 'unit_barang', "Ekspor CSV Laporan Inventaris Aset ({$rows->count()} unit).", $actor);

        $filename = sprintf('laporan-inventaris-aset-%s.csv', now()->format('Ymd-His'));

        return $this->streamCsv($filename, [
            'Kode Aset',
            'Nomor Seri',
            'Kategori',
            'Nama Barang',
            'Merk / Model',
            'Lokasi Gudang',
            'Kode Rak',
            'Status Unit',
            'Kondisi Fisik',
            'Tarif Sewa Harian (Rp)',
        ], function ($handle) use ($rows): void {
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->kode_aset,
                    $row->nomor_seri ?? '-',
                    $row->barang?->kategori?->nama_kategori ?? '-',
                    $row->barang?->nama_barang ?? '-',
                    $row->barang?->merk_model ?? '-',
                    $row->lokasi_gudang,
                    $row->kode_rak ?? '-',
                    $row->status_unit,
                    $row->kondisi_fisik,
                    number_format((float) ($row->barang?->tarif_sewa_harian ?? 0), 2, '.', ''),
                ]);
            }
        });
    }

    /**
     * Stream Excel-friendly UTF-8 BOM CSV for Asset Maintenance Costs Report.
     *
     * @param  array{tgl_mulai?: string|null, tgl_selesai?: string|null, status?: string|null, lokasi_gudang?: string|null}  $filters
     */
    public function exportMaintenanceCsv(array $filters, ?User $actor = null): StreamedResponse
    {
        $tglMulai = $filters['tgl_mulai'] ?? null;
        $tglSelesai = $filters['tgl_selesai'] ?? null;
        $status = $filters['status'] ?? null;
        $lokasiGudang = $filters['lokasi_gudang'] ?? null;

        $rows = MaintenanceLog::query()
            ->with([
                'unit:id_unit,id_barang,kode_aset,lokasi_gudang,status_unit',
                'unit.barang:id_barang,nama_barang',
                'creator:id,name',
            ])
            ->when(is_string($tglMulai) && $tglMulai !== '', fn ($q) => $q->whereDate('tanggal_masuk', '>=', $tglMulai))
            ->when(is_string($tglSelesai) && $tglSelesai !== '', fn ($q) => $q->whereDate('tanggal_masuk', '<=', $tglSelesai))
            ->when(is_string($status) && in_array($status, ['dijadwalkan', 'dalam_servis', 'selesai'], true), fn ($q) => $q->where('status', $status))
            ->when(is_string($lokasiGudang) && $lokasiGudang !== '', fn ($q) => $q->whereHas('unit', fn ($uq) => $uq->where('lokasi_gudang', $lokasiGudang)))
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id')
            ->get();

        $this->logExport('EKSPOR_CSV_MAINTENANCE', 'maintenance_logs', "Ekspor CSV Laporan Perawatan & Servis ({$rows->count()} log).", $actor);

        $filename = sprintf('laporan-maintenance-aset-%s.csv', now()->format('Ymd-His'));

        return $this->streamCsv($filename, [
            'ID Log',
            'Kode Aset',
            'Nama Barang',
            'Lokasi Gudang',
            'Tanggal Masuk',
            'Tanggal Selesai',
            'Jenis Kerusakan',
            'Vendor / Teknisi',
            'Status Servis',
            'Biaya Perbaikan (Rp)',
            'Catatan',
            'Dicatat Oleh',
        ], function ($handle) use ($rows): void {
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->unit?->kode_aset ?? '-',
                    $row->unit?->barang?->nama_barang ?? '-',
                    $row->unit?->lokasi_gudang ?? '-',
                    $row->tanggal_masuk->toDateString(),
                    $row->tanggal_selesai?->toDateString() ?? '-',
                    $row->jenis_kerusakan,
                    $row->vendor ?? '-',
                    $row->status,
                    number_format((float) $row->biaya, 2, '.', ''),
                    $row->catatan ?? '-',
                    $row->creator?->name ?? '-',
                ]);
            }
        });
    }

    /**
     * @param  list<string>  $headers
     * @param  callable(resource): void  $writer
     */
    private function streamCsv(string $filename, array $headers, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $writer): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            $writer($handle);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function logExport(string $aksi, string $tabel, string $deskripsi, ?User $actor): void
    {
        LogAktivitas::query()->create([
            'id_user' => $actor?->id,
            'aksi' => $aksi,
            'tabel_terkait' => $tabel,
            'id_referensi' => 0,
            'deskripsi' => $deskripsi,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
