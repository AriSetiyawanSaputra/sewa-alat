<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Requests\PetugasLaporanFilterRequest;
use App\Services\LaporanPetugasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class LaporanPetugasController extends Controller
{
    public function __construct(
        private readonly LaporanPetugasService $laporanPetugasService,
    ) {}

    public function index(PetugasLaporanFilterRequest $request): Response
    {
        $report = $this->laporanPetugasService->getOperationalReport(
            $request->validated(),
            paginate: true,
        );

        return Inertia::render('Petugas/Laporan/Index', [
            'transaksi' => $report['transaksi'],
            'summary' => $report['summary'],
            'filters' => $report['filters'],
            'today' => now()->toDateString(),
        ]);
    }

    public function exportPdf(PetugasLaporanFilterRequest $request): HttpResponse
    {
        $validated = $request->validated();
        $mode = (string) ($validated['mode'] ?? 'stream');

        $report = $this->laporanPetugasService->getOperationalReport(
            $validated,
            paginate: false,
        );

        $pdf = Pdf::loadView('pdf.laporan.operasional-petugas', [
            'transaksi' => $report['transaksi'],
            'summary' => $report['summary'],
            'filters' => $report['filters'],
            'petugasName' => $request->user()?->name ?? '-',
            'printedAt' => now()->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true);

        $filename = sprintf(
            'laporan-operasional-petugas-%s-sd-%s.pdf',
            $report['filters']['tanggal_mulai'],
            $report['filters']['tanggal_selesai'],
        );

        return $mode === 'download'
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
