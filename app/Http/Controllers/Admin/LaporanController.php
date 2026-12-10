<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanFilterRequest;
use App\Models\Kategori;
use App\Models\MaintenanceLog;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\StockOpname;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\ExportService;
use App\Services\MaintenanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly ExportService $exportService,
        private readonly MaintenanceService $maintenanceService,
    ) {}

    public function index(): Response
    {
        $kategoris = Kategori::query()
            ->orderBy('kode_kategori')
            ->get(['id_kategori', 'kode_kategori', 'nama_kategori', 'kode_warna']);

        $lokasiOptions = UnitBarang::query()
            ->select('lokasi_gudang')
            ->distinct()
            ->orderBy('lokasi_gudang')
            ->pluck('lokasi_gudang');

        $opnames = StockOpname::query()
            ->with('petugas:id,name')
            ->withCount([
                'details as cocok_count' => fn ($q) => $q->where('status_temuan', 'cocok'),
                'details as salah_lokasi_count' => fn ($q) => $q->where('status_temuan', 'salah_lokasi'),
                'details as hilang_count' => fn ($q) => $q->where('status_temuan', 'hilang'),
            ])
            ->orderByDesc('id_opname')
            ->limit(20)
            ->get();

        $unitCounts = UnitBarang::query()
            ->select('status_unit', DB::raw('COUNT(*) as total'))
            ->groupBy('status_unit')
            ->pluck('total', 'status_unit');

        $roiAnalytics = $this->maintenanceService->buildUnitRoiAnalytics();

        return Inertia::render('Admin/Laporan/Index', [
            'kategoris' => $kategoris,
            'lokasiOptions' => $lokasiOptions,
            'opnames' => $opnames,
            'roiAnalytics' => $roiAnalytics,
            'defaultPeriode' => [
                'tgl_mulai' => now()->startOfMonth()->toDateString(),
                'tgl_selesai' => now()->toDateString(),
            ],
            'summary' => [
                'totalTransaksi' => Penyewaan::query()->where('status', '!=', 'ditolak')->count(),
                'pendapatanLunas' => (float) Penyewaan::query()->where('status_pembayaran', 'lunas')->sum('total_biaya_sewa'),
                'pendapatanBelumBayar' => (float) Penyewaan::query()->where('status', '!=', 'ditolak')->where('status_pembayaran', 'belum_bayar')->sum('total_biaya_sewa'),
                'totalDendaLunas' => (float) Pengembalian::query()->where('status_denda', 'lunas')->sum(DB::raw('total_denda + denda_kerusakan')),
                'totalDendaBelumLunas' => (float) Pengembalian::query()->where('status_denda', 'belum_lunas')->sum(DB::raw('total_denda + denda_kerusakan')),
                'unitTersedia' => (int) ($unitCounts['tersedia'] ?? 0),
                'unitDipinjam' => (int) ($unitCounts['dipinjam'] ?? 0),
                'unitPerawatan' => (int) ($unitCounts['perawatan'] ?? 0),
                'unitRusak' => (int) ($unitCounts['rusak'] ?? 0),
                'unitHilang' => (int) ($unitCounts['hilang'] ?? 0),
                'totalBiayaServis' => (float) MaintenanceLog::query()->sum('biaya'),
            ],
        ]);
    }

    public function pendapatanSewa(LaporanFilterRequest $request): HttpResponse
    {
        $tglMulai = $request->validated('tgl_mulai');
        $tglSelesai = $request->validated('tgl_selesai');
        $mode = (string) ($request->validated('mode') ?? 'stream');

        $transaksi = Penyewaan::query()
            ->with([
                'penyewa:id,name,no_hp',
                'barang:id_barang,nama_barang',
                'pengembalian:id_pengembalian,id_penyewaan,total_denda,status_denda',
            ])
            ->where('status', '!=', 'ditolak')
            ->when(is_string($tglMulai) && $tglMulai !== '', fn ($q) => $q->whereDate('tgl_sewa', '>=', $tglMulai))
            ->when(is_string($tglSelesai) && $tglSelesai !== '', fn ($q) => $q->whereDate('tgl_sewa', '<=', $tglSelesai))
            ->orderByDesc('tgl_sewa')
            ->orderByDesc('id_penyewaan')
            ->get();

        $totalLunas = (float) $transaksi->where('status_pembayaran', 'lunas')->sum('total_biaya_sewa');
        $totalBelumBayar = (float) $transaksi->where('status_pembayaran', 'belum_bayar')->sum('total_biaya_sewa');
        $totalDenda = (float) $transaksi->sum(fn (Penyewaan $p): float => (float) ($p->pengembalian !== null ? $p->pengembalian->total_denda : 0));

        $pdf = Pdf::loadView('pdf.laporan.pendapatan-sewa', [
            'transaksi' => $transaksi,
            'tglMulai' => $tglMulai,
            'tglSelesai' => $tglSelesai,
            'summary' => [
                'jumlah_transaksi' => $transaksi->count(),
                'total_lunas' => $totalLunas,
                'total_belum_bayar' => $totalBelumBayar,
                'total_denda' => $totalDenda,
                'total_keseluruhan' => $totalLunas + $totalBelumBayar + $totalDenda,
            ],
            'printedAt' => now()->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true);

        $filename = sprintf('laporan-pendapatan-sewa-%s.pdf', now()->format('Ymd-His'));

        return $mode === 'download' ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function denda(LaporanFilterRequest $request): HttpResponse
    {
        $tglMulai = $request->validated('tgl_mulai');
        $tglSelesai = $request->validated('tgl_selesai');
        $statusDenda = $request->validated('status_denda');
        $mode = (string) ($request->validated('mode') ?? 'stream');

        $dendas = Pengembalian::query()
            ->with([
                'penyewaan:id_penyewaan,kode_transaksi,id_penyewa,id_barang,jumlah_sewa,tgl_kembali_rencana',
                'penyewaan.penyewa:id,name,no_hp',
                'penyewaan.barang:id_barang,nama_barang,denda_per_hari',
                'petugas:id,name',
            ])
            ->where('total_denda', '>', 0)
            ->when(is_string($tglMulai) && $tglMulai !== '', fn ($q) => $q->whereDate('tgl_kembali', '>=', $tglMulai))
            ->when(is_string($tglSelesai) && $tglSelesai !== '', fn ($q) => $q->whereDate('tgl_kembali', '<=', $tglSelesai))
            ->when(is_string($statusDenda) && $statusDenda !== '', fn ($q) => $q->where('status_denda', $statusDenda))
            ->orderByDesc('tgl_kembali')
            ->get();

        $pdf = Pdf::loadView('pdf.laporan.denda', [
            'dendas' => $dendas,
            'tglMulai' => $tglMulai,
            'tglSelesai' => $tglSelesai,
            'summary' => [
                'jumlah_kasus' => $dendas->count(),
                'total_lunas' => (float) $dendas->where('status_denda', 'lunas')->sum('total_denda'),
                'total_belum_lunas' => (float) $dendas->where('status_denda', 'belum_lunas')->sum('total_denda'),
                'total_semua' => (float) $dendas->sum('total_denda'),
            ],
            'printedAt' => now()->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true);

        $filename = sprintf('laporan-denda-keterlambatan-%s.pdf', now()->format('Ymd-His'));

        return $mode === 'download' ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function inventarisAset(LaporanFilterRequest $request): HttpResponse
    {
        $lokasiGudang = $request->validated('lokasi_gudang');
        $idKategori = $request->validated('id_kategori');
        $statusUnit = $request->validated('status_unit');
        $mode = (string) ($request->validated('mode') ?? 'stream');

        $units = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang,merk_model,tarif_sewa_harian',
                'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
            ])
            ->when(is_string($lokasiGudang) && $lokasiGudang !== '', fn ($q) => $q->where('lokasi_gudang', $lokasiGudang))
            ->when($idKategori !== null && $idKategori !== '', fn ($q) => $q->whereHas('barang', fn ($bq) => $bq->where('id_kategori', (int) $idKategori)))
            ->when(is_string($statusUnit) && $statusUnit !== '', fn ($q) => $q->where('status_unit', $statusUnit))
            ->orderBy('lokasi_gudang')
            ->orderBy('kode_aset')
            ->get();

        $pdf = Pdf::loadView('pdf.laporan.inventaris-aset', [
            'units' => $units,
            'filterLokasi' => $lokasiGudang,
            'filterStatus' => $statusUnit,
            'summary' => [
                'total' => $units->count(),
                'tersedia' => $units->where('status_unit', 'tersedia')->count(),
                'dipinjam' => $units->where('status_unit', 'dipinjam')->count(),
                'rusak' => $units->where('status_unit', 'rusak')->count(),
                'hilang' => $units->where('status_unit', 'hilang')->count(),
            ],
            'printedAt' => now()->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true);

        $filename = sprintf('laporan-inventaris-aset-%s.pdf', now()->format('Ymd-His'));

        return $mode === 'download' ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function beritaAcaraOpname(Request $request, StockOpname $stockOpname): HttpResponse
    {
        $stockOpname->load([
            'petugas:id,name',
            'details' => fn ($q) => $q->orderBy('status_temuan')->orderBy('id'),
            'details.unit' => fn ($q) => $q->withTrashed()->with([
                'barang:id_barang,id_kategori,nama_barang',
                'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
            ]),
        ]);

        $summary = [
            'cocok' => $stockOpname->details->where('status_temuan', 'cocok')->count(),
            'salah_lokasi' => $stockOpname->details->where('status_temuan', 'salah_lokasi')->count(),
            'hilang' => $stockOpname->details->where('status_temuan', 'hilang')->count(),
            'total' => $stockOpname->details->count(),
        ];

        $pdf = Pdf::loadView('pdf.laporan.berita-acara-opname', [
            'opname' => $stockOpname,
            'summary' => $summary,
            'printedAt' => now()->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true);

        $filename = sprintf('berita-acara-opname-%d-%s.pdf', $stockOpname->id_opname, now()->format('Ymd'));

        return $request->string('mode')->toString() === 'download'
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    public function pendapatanSewaCsv(LaporanFilterRequest $request): StreamedResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();

        return $this->exportService->exportPendapatanSewaCsv($request->validated(), $actor);
    }

    public function dendaCsv(LaporanFilterRequest $request): StreamedResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();

        return $this->exportService->exportDendaCsv($request->validated(), $actor);
    }

    public function inventarisAsetCsv(LaporanFilterRequest $request): StreamedResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();

        return $this->exportService->exportInventarisAsetCsv($request->validated(), $actor);
    }

    public function maintenanceCsv(LaporanFilterRequest $request): StreamedResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();

        return $this->exportService->exportMaintenanceCsv($request->validated(), $actor);
    }
}
