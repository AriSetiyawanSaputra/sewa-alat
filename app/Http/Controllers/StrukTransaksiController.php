<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrintStrukRequest;
use App\Models\Penyewaan;
use App\Services\LaporanPetugasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;

class StrukTransaksiController extends Controller
{
    public function __construct(
        private readonly LaporanPetugasService $laporanPetugasService,
    ) {}

    public function show(PrintStrukRequest $request, Penyewaan $penyewaan): HttpResponse|RedirectResponse
    {
        if (! $this->laporanPetugasService->canPrintStruk($penyewaan)) {
            $message = 'Struk hanya dapat dicetak untuk transaksi berstatus disetujui atau dikembalikan.';

            if ($request->header('X-Inertia') !== null) {
                return redirect()->back()->with('error', $message);
            }

            abort(422, $message);
        }

        $format = (string) ($request->validated('format') ?? 'thermal');
        $mode = (string) ($request->validated('mode') ?? 'stream');
        $data = $this->laporanPetugasService->buildStrukData($penyewaan);

        if ($format === 'a5') {
            $pdf = Pdf::loadView('pdf.struk.a5', $data)
                ->setPaper('a5', 'portrait')
                ->setOption('isHtml5ParserEnabled', true);
        } else {
            // 80mm = 226.77pt width; dynamic vertical height prevents awkward mid-receipt page breaks
            $unitCount = count($data['units']);
            $itemCount = count($data['items']);
            $heightPt = 600 + ($unitCount * 26) + ($itemCount * 28) + ($data['is_returned'] ? 95 : 0);

            $pdf = Pdf::loadView('pdf.struk.thermal', $data)
                ->setPaper([0, 0, 226.77, $heightPt], 'portrait')
                ->setOption('isHtml5ParserEnabled', true);
        }

        $suffix = $format === 'a5' ? 'bukti-a5' : 'struk-80mm';
        $filename = sprintf('%s-%s.pdf', $suffix, strtolower($penyewaan->kode_transaksi));

        return $mode === 'download'
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
