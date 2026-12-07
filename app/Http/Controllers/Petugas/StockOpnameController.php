<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockOpnameRequest;
use App\Http\Requests\SyncStockOpnameRequest;
use App\Models\StockOpname;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\StockOpnameService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StockOpnameController extends Controller
{
    public function __construct(
        private readonly StockOpnameService $stockOpnameService,
    ) {}

    public function index(): Response
    {
        $lokasiOptions = UnitBarang::query()
            ->select(
                'lokasi_gudang',
                DB::raw('COUNT(*) as total_unit'),
                DB::raw("SUM(CASE WHEN status_unit != 'dipinjam' THEN 1 ELSE 0 END) as expected_gudang"),
            )
            ->groupBy('lokasi_gudang')
            ->orderBy('lokasi_gudang')
            ->get();

        $sessions = StockOpname::query()
            ->with('petugas:id,name')
            ->withCount([
                'details as cocok_count' => fn ($q) => $q->where('status_temuan', 'cocok'),
                'details as salah_lokasi_count' => fn ($q) => $q->where('status_temuan', 'salah_lokasi'),
                'details as hilang_count' => fn ($q) => $q->where('status_temuan', 'hilang'),
            ])
            ->orderByDesc('id_opname')
            ->paginate(10);

        return Inertia::render('Petugas/StockOpname/Index', [
            'lokasiOptions' => $lokasiOptions,
            'sessions' => $sessions,
        ]);
    }

    public function store(StoreStockOpnameRequest $request): RedirectResponse
    {
        /** @var User $petugas */
        $petugas = $request->user();

        $opname = $this->stockOpnameService->startSession(
            $petugas,
            (string) $request->validated('lokasi_gudang'),
            $request->validated('catatan'),
        );

        return redirect()
            ->route('petugas.stock-opname.show', $opname)
            ->with('success', "Sesi stock opname #{$opname->id_opname} untuk {$opname->lokasi_gudang} dimulai.");
    }

    public function show(StockOpname $stockOpname): Response
    {
        $stockOpname->load([
            'petugas:id,name',
            'details' => fn ($q) => $q->orderByDesc('waktu_scan')->orderBy('id'),
            'details.unit' => fn ($q) => $q->withTrashed()->with([
                'barang:id_barang,id_kategori,nama_barang',
                'barang.kategori:id_kategori,kode_kategori,kode_warna',
            ]),
        ]);

        $expectedUnits = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang',
                'barang.kategori:id_kategori,kode_kategori,kode_warna',
            ])
            ->where('lokasi_gudang', $stockOpname->lokasi_gudang)
            ->where('status_unit', '!=', 'dipinjam')
            ->orderBy('kode_aset')
            ->get(['id_unit', 'id_barang', 'kode_aset', 'kode_rak', 'status_unit', 'kondisi_fisik', 'lokasi_gudang']);

        $borrowedCount = UnitBarang::query()
            ->where('lokasi_gudang', $stockOpname->lokasi_gudang)
            ->where('status_unit', 'dipinjam')
            ->count();

        return Inertia::render('Petugas/StockOpname/Session', [
            'opname' => $stockOpname,
            'expectedUnits' => $expectedUnits,
            'borrowedCount' => $borrowedCount,
        ]);
    }

    public function sync(SyncStockOpnameRequest $request, StockOpname $stockOpname): RedirectResponse
    {
        /** @var array<int, string> $kodeAsets */
        $kodeAsets = $request->validated('kode_asets');

        $result = $this->stockOpnameService->syncScans(
            $stockOpname,
            $kodeAsets,
            $request->validated('catatan'),
        );

        $message = "Berhasil menyimpan {$result['processed']} unit terpindai ke server.";
        if ($result['unknown_codes'] !== []) {
            $message .= ' Kode tidak dikenali: '.implode(', ', $result['unknown_codes']).'.';
        }

        return redirect()
            ->route('petugas.stock-opname.show', $stockOpname)
            ->with('success', $message);
    }

    public function finalize(SyncStockOpnameRequest $request, StockOpname $stockOpname): RedirectResponse
    {
        /** @var array<int, string> $kodeAsets */
        $kodeAsets = $request->validated('kode_asets');

        $finished = $this->stockOpnameService->finalizeSession(
            $stockOpname,
            $kodeAsets,
            $request->validated('catatan'),
        );

        return redirect()
            ->route('petugas.stock-opname.show', $finished)
            ->with('success', "Sesi stock opname #{$finished->id_opname} telah selesai difinalisasi.");
    }

    public function exportPdf(Request $request, StockOpname $stockOpname): HttpResponse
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

        if ($request->string('mode')->toString() === 'download') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
