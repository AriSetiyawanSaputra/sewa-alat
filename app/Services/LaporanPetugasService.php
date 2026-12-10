<?php

namespace App\Services;

use App\Models\Penyewaan;
use App\Models\PenyewaanItem;
use App\Models\PenyewaanUnit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class LaporanPetugasService
{
    public const PRINTABLE_STATUSES = ['disetujui', 'dikembalikan'];

    public function __construct(
        private readonly QrCodeGeneratorService $qrCodeGenerator,
        private readonly SettingService $settingService,
    ) {}

    public function canPrintStruk(Penyewaan $penyewaan): bool
    {
        return in_array($penyewaan->status, self::PRINTABLE_STATUSES, true);
    }

    /**
     * Build normalized data payload for thermal 80mm and A5 receipt PDF templates.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function buildStrukData(Penyewaan $penyewaan): array
    {
        if (! $this->canPrintStruk($penyewaan)) {
            throw ValidationException::withMessages([
                'status' => 'Struk hanya dapat dicetak untuk transaksi berstatus disetujui atau dikembalikan.',
            ]);
        }

        $penyewaan->loadMissing([
            'penyewa:id,name,email,nik_identitas,no_hp,alamat',
            'petugas:id,name',
            'barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan,tarif_sewa_harian,denda_per_hari',
            'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
            'items.barang:id_barang,id_kategori,nama_barang,merk_model,denda_per_hari',
            'units.unit:id_unit,id_barang,kode_aset,nomor_seri,lokasi_gudang,kode_rak,kondisi_fisik',
            'pengembalian:id_pengembalian,id_penyewaan,id_petugas,tgl_kembali,hari_terlambat,total_denda,status_denda,catatan_pengembalian',
            'pengembalian.petugas:id,name',
        ]);

        $isReturned = $penyewaan->status === 'dikembalikan';
        $pengembalian = $penyewaan->pengembalian;
        $barang = $penyewaan->barang;

        $totalBiayaSewa = (float) $penyewaan->total_biaya_sewa;
        $totalDenda = $pengembalian !== null ? (float) $pengembalian->total_denda : 0.0;
        $dendaKerusakan = (float) $penyewaan->denda_kerusakan;

        $items = $penyewaan->items->isNotEmpty()
            ? $penyewaan->items->map(fn (PenyewaanItem $item): array => [
                'nama_barang' => $item->barang?->nama_barang ?? '-',
                'nama_paket' => $item->nama_paket_snapshot,
                'jumlah' => (int) $item->jumlah,
                'tarif_harian' => (float) $item->tarif_harian_snapshot,
                'subtotal' => (float) $item->subtotal,
                'denda_per_hari' => (float) ($item->barang?->denda_per_hari ?? 0),
            ])->values()->all()
            : [[
                'nama_barang' => $barang?->nama_barang ?? '-',
                'nama_paket' => null,
                'jumlah' => (int) $penyewaan->jumlah_sewa,
                'tarif_harian' => (float) ($barang?->tarif_sewa_harian ?? 0),
                'subtotal' => $totalBiayaSewa,
                'denda_per_hari' => (float) ($barang?->denda_per_hari ?? 0),
            ]];

        $units = $penyewaan->units->map(fn (PenyewaanUnit $pu): array => [
            'kode_aset' => $pu->unit?->kode_aset ?? '-',
            'nomor_seri' => $pu->unit?->nomor_seri,
            'kondisi_keluar' => $pu->kondisi_keluar,
            'kondisi_kembali' => $pu->kondisi_kembali,
            'catatan_unit' => $pu->catatan_unit,
        ])->values()->all();

        $petugasName = $isReturned && $pengembalian?->petugas !== null
            ? $pengembalian->petugas->name
            : ($penyewaan->petugas?->name ?? '-');

        $storeSettings = $this->settingService->publicSettings();

        return [
            'penyewaan' => $penyewaan,
            'store' => $storeSettings,
            'document_title' => $isReturned ? 'STRUK PENGEMBALIAN & LUNAS' : 'STRUK SERAH TERIMA SEWA',
            'document_subtitle' => $isReturned
                ? 'Berita Acara & Bukti Penyelesaian Pengembalian Alat'
                : 'Berita Acara & Bukti Serah Terima Penyewaan Alat',
            'qr_data_uri' => $this->qrCodeGenerator->generateBase64Svg($penyewaan->kode_transaksi, 160, 1),
            'items' => $items,
            'units' => $units,
            'finansial' => [
                'tarif_sewa_harian' => $barang !== null ? (float) $barang->tarif_sewa_harian : 0.0,
                'durasi_hari' => (int) $penyewaan->durasi_hari,
                'jumlah_sewa' => (int) $penyewaan->jumlah_sewa,
                'total_biaya_sewa' => $totalBiayaSewa,
                'status_pembayaran' => $penyewaan->status_pembayaran,
                'metode_pembayaran' => $penyewaan->metode_pembayaran ?? 'tunai',
                'jenis_jaminan' => $penyewaan->jenis_jaminan ?? 'tanpa_jaminan',
                'nominal_deposit' => (float) ($penyewaan->nominal_deposit ?? 0),
                'status_deposit' => $penyewaan->status_deposit ?? 'tidak_ada',
                'denda_per_hari' => $barang !== null ? (float) $barang->denda_per_hari : 0.0,
                'hari_terlambat' => $pengembalian !== null ? (int) $pengembalian->hari_terlambat : 0,
                'total_denda' => $totalDenda,
                'denda_kerusakan' => $dendaKerusakan,
                'status_denda' => $pengembalian !== null ? $pengembalian->status_denda : 'tidak_ada',
                'total_akhir' => $totalBiayaSewa + $totalDenda + $dendaKerusakan,
            ],
            'petugas_name' => $petugasName,
            'printed_at' => now()->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
            'is_returned' => $isReturned,
        ];
    }

    /**
     * Build operational report dataset and KPI aggregates for Petugas.
     *
     * @param  array{tanggal_mulai?: string|null, tanggal_selesai?: string|null, status?: string|null, status_pembayaran?: string|null}  $rawFilters
     * @return array{
     *     transaksi: LengthAwarePaginator<int, Penyewaan>|Collection<int, Penyewaan>,
     *     summary: array<string, int|float>,
     *     filters: array{tanggal_mulai: string, tanggal_selesai: string, status: string, status_pembayaran: string},
     * }
     */
    public function getOperationalReport(array $rawFilters, bool $paginate = true): array
    {
        $tanggalMulai = isset($rawFilters['tanggal_mulai']) && is_string($rawFilters['tanggal_mulai']) && $rawFilters['tanggal_mulai'] !== ''
            ? $rawFilters['tanggal_mulai']
            : now()->subDays(6)->toDateString();

        $tanggalSelesai = isset($rawFilters['tanggal_selesai']) && is_string($rawFilters['tanggal_selesai']) && $rawFilters['tanggal_selesai'] !== ''
            ? $rawFilters['tanggal_selesai']
            : now()->toDateString();

        $status = isset($rawFilters['status']) && is_string($rawFilters['status']) && in_array($rawFilters['status'], ['semua', 'disetujui', 'dikembalikan', 'ditolak'], true)
            ? $rawFilters['status']
            : 'semua';

        $statusPembayaran = isset($rawFilters['status_pembayaran']) && is_string($rawFilters['status_pembayaran']) && in_array($rawFilters['status_pembayaran'], ['semua', 'belum_bayar', 'lunas'], true)
            ? $rawFilters['status_pembayaran']
            : 'semua';

        $baseQuery = Penyewaan::query()
            ->when($tanggalMulai !== '', fn (Builder $q) => $q->whereDate('tgl_sewa', '>=', $tanggalMulai))
            ->when($tanggalSelesai !== '', fn (Builder $q) => $q->whereDate('tgl_sewa', '<=', $tanggalSelesai))
            ->when(
                $status !== 'semua',
                fn (Builder $q) => $q->where('status', $status),
                fn (Builder $q) => $q->whereIn('status', ['disetujui', 'dikembalikan', 'ditolak']),
            )
            ->when(
                $statusPembayaran !== 'semua',
                fn (Builder $q) => $q->where('status_pembayaran', $statusPembayaran),
            );

        $allMatching = (clone $baseQuery)
            ->with('pengembalian:id_pengembalian,id_penyewaan,total_denda,status_denda')
            ->get([
                'id_penyewaan',
                'jumlah_sewa',
                'total_biaya_sewa',
                'status',
                'status_pembayaran',
            ]);

        $nonRejected = $allMatching->where('status', '!=', 'ditolak');

        $summary = [
            'total_transaksi' => $allMatching->count(),
            'transaksi_disetujui' => $allMatching->where('status', 'disetujui')->count(),
            'transaksi_dikembalikan' => $allMatching->where('status', 'dikembalikan')->count(),
            'transaksi_ditolak' => $allMatching->where('status', 'ditolak')->count(),
            'unit_disewa' => (int) $allMatching->where('status', 'disetujui')->sum('jumlah_sewa'),
            'unit_kembali' => (int) $allMatching->where('status', 'dikembalikan')->sum('jumlah_sewa'),
            'total_biaya_sewa' => (float) $nonRejected->sum('total_biaya_sewa'),
            'total_biaya_lunas' => (float) $nonRejected->where('status_pembayaran', 'lunas')->sum('total_biaya_sewa'),
            'total_biaya_belum_bayar' => (float) $nonRejected->where('status_pembayaran', 'belum_bayar')->sum('total_biaya_sewa'),
            'total_denda' => (float) $allMatching->sum(fn (Penyewaan $p): float => (float) ($p->pengembalian?->total_denda ?? 0)),
            'total_denda_lunas' => (float) $allMatching->sum(
                fn (Penyewaan $p): float => $p->pengembalian?->status_denda === 'lunas' ? (float) $p->pengembalian->total_denda : 0.0,
            ),
            'total_denda_belum_lunas' => (float) $allMatching->sum(
                fn (Penyewaan $p): float => $p->pengembalian?->status_denda === 'belum_lunas' ? (float) $p->pengembalian->total_denda : 0.0,
            ),
        ];

        $listingQuery = (clone $baseQuery)
            ->with([
                'penyewa:id,name,no_hp,nik_identitas',
                'petugas:id,name',
                'barang:id_barang,id_kategori,nama_barang,merk_model,denda_per_hari',
                'barang.kategori:id_kategori,kode_kategori,kode_warna',
                'items.barang:id_barang,nama_barang',
                'units.unit:id_unit,kode_aset',
                'pengembalian:id_pengembalian,id_penyewaan,tgl_kembali,hari_terlambat,total_denda,status_denda',
            ])
            ->orderByDesc('tgl_sewa')
            ->orderByDesc('id_penyewaan');

        $transaksi = $paginate
            ? $listingQuery->paginate(12)->withQueryString()
            : $listingQuery->get();

        return [
            'transaksi' => $transaksi,
            'summary' => $summary,
            'filters' => [
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'status' => $status,
                'status_pembayaran' => $statusPembayaran,
            ],
        ];
    }
}
