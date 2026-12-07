<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExportStikerQrRequest;
use App\Models\Kategori;
use App\Models\UnitBarang;
use App\Services\QrCodeGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StikerQrController extends Controller
{
    public function __construct(
        private readonly QrCodeGeneratorService $qrCodeGenerator,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', UnitBarang::class);

        $search = trim((string) $request->string('search'));
        $idKategori = trim((string) $request->string('id_kategori'));
        $lokasiGudang = trim((string) $request->string('lokasi_gudang'));
        $kodeRak = trim((string) $request->string('kode_rak'));
        $statusUnit = trim((string) $request->string('status_unit'));
        $createdFrom = trim((string) $request->string('created_from'));

        $units = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan',
                'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('kode_aset', 'like', "%{$search}%")
                        ->orWhere('nomor_seri', 'like', "%{$search}%")
                        ->orWhere('kode_rak', 'like', "%{$search}%")
                        ->orWhereHas('barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($idKategori !== '', fn ($q) => $q->whereHas('barang', fn ($bq) => $bq->where('id_kategori', (int) $idKategori)))
            ->when($lokasiGudang !== '', fn ($q) => $q->where('lokasi_gudang', $lokasiGudang))
            ->when($kodeRak !== '', fn ($q) => $q->where('kode_rak', 'like', "%{$kodeRak}%"))
            ->when(in_array($statusUnit, ['tersedia', 'dipinjam', 'rusak', 'hilang'], true), fn ($q) => $q->where('status_unit', $statusUnit))
            ->when($createdFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $createdFrom))
            ->orderBy('kode_aset')
            ->get()
            ->map(function (UnitBarang $unit): array {
                $barang = $unit->barang;
                $kategori = $barang?->kategori;

                return [
                    'id_unit' => $unit->id_unit,
                    'kode_aset' => $unit->kode_aset,
                    'nomor_seri' => $unit->nomor_seri,
                    'lokasi_gudang' => $unit->lokasi_gudang,
                    'kode_rak' => $unit->kode_rak,
                    'status_unit' => $unit->status_unit,
                    'kondisi_fisik' => $unit->kondisi_fisik,
                    'nama_barang' => $barang !== null ? $barang->nama_barang : '-',
                    'tipe_pelabelan' => $barang !== null ? $barang->tipe_pelabelan : 'unit',
                    'kode_kategori' => $kategori !== null ? $kategori->kode_kategori : '-',
                    'nama_kategori' => $kategori !== null ? $kategori->nama_kategori : '-',
                    'kode_warna' => $kategori !== null ? $kategori->kode_warna : '#2563EB',
                    'created_at' => $unit->created_at?->toISOString(),
                ];
            });

        $kategoris = Kategori::query()
            ->orderBy('kode_kategori')
            ->get(['id_kategori', 'kode_kategori', 'nama_kategori', 'kode_warna']);

        $lokasiOptions = UnitBarang::query()
            ->select('lokasi_gudang')
            ->distinct()
            ->orderBy('lokasi_gudang')
            ->pluck('lokasi_gudang');

        return Inertia::render('Admin/CetakStiker/Index', [
            'units' => $units,
            'kategoris' => $kategoris,
            'lokasiOptions' => $lokasiOptions,
            'filters' => [
                'search' => $search,
                'id_kategori' => $idKategori,
                'lokasi_gudang' => $lokasiGudang,
                'kode_rak' => $kodeRak,
                'status_unit' => $statusUnit,
                'created_from' => $createdFrom,
            ],
        ]);
    }

    public function exportPdf(ExportStikerQrRequest $request): HttpResponse
    {
        Gate::authorize('viewAny', UnitBarang::class);

        /** @var array{unit_ids: array<int, int|string>, ukuran: string, mode?: string|null} $validated */
        $validated = $request->validated();

        $ukuran = $validated['ukuran'];
        $mode = $validated['mode'] ?? 'stream';

        $units = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang',
                'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
            ])
            ->whereIn('id_unit', $validated['unit_ids'])
            ->orderBy('kode_aset')
            ->get();

        $stickers = $units->map(function (UnitBarang $unit): array {
            $barang = $unit->barang;
            $kategori = $barang?->kategori;

            return [
                'kode_aset' => $unit->kode_aset,
                'nama_barang' => $barang !== null ? $barang->nama_barang : '-',
                'kode_rak' => $unit->kode_rak ?: $unit->lokasi_gudang,
                'lokasi_gudang' => $unit->lokasi_gudang,
                'kode_kategori' => $kategori !== null ? $kategori->kode_kategori : '-',
                'kode_warna' => $kategori !== null ? $kategori->kode_warna : '#2563EB',
                'qr_data_uri' => $this->qrCodeGenerator->generateBase64Svg($unit->kode_aset, 180, 1),
            ];
        })->all();

        $pdf = Pdf::loadView('pdf.stiker-qr', [
            'stickers' => $stickers,
            'ukuran' => $ukuran,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('dpi', 96);

        $filename = sprintf('stiker-qr-sewaalat-%smm-%s.pdf', $ukuran, now()->format('Ymd-His'));

        if ($mode === 'download') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
