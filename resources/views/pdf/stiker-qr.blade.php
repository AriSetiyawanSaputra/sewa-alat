<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Stiker QR SewaAlat ({{ $ukuran }} mm)</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 5mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            color: #0f172a;
            background: #ffffff;
        }

        .sheet-header {
            margin-bottom: 3mm;
            padding-bottom: 1.5mm;
            border-bottom: 0.25mm solid #cbd5e1;
            font-size: 7pt;
            color: #475569;
        }

        .sheet-header strong {
            color: #0f172a;
        }

        .sticker-grid {
            font-size: 0;
            line-height: 0;
        }

        /* =========================================================
         * 1. UKURAN 50 x 25 mm (Perangkat Besar / Standar)
         * ========================================================= */
        .sticker-50x25 {
            display: inline-block;
            vertical-align: top;
            width: 50mm;
            height: 25mm;
            margin: 0 2.5mm 2.5mm 0;
            border: 0.2mm dashed #94a3b8;
            overflow: hidden;
            page-break-inside: avoid;
            background: #ffffff;
        }

        .sticker-50x25 table {
            width: 50mm;
            height: 25mm;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .sticker-50x25 .strip-cell {
            width: 3.5mm;
            height: 25mm;
            padding: 0;
        }

        .sticker-50x25 .qr-cell {
            width: 19mm;
            height: 25mm;
            padding: 1.5mm 1mm;
            text-align: center;
            vertical-align: middle;
        }

        .sticker-50x25 .qr-img {
            width: 17mm;
            height: 17mm;
            display: block;
            margin: 0 auto;
        }

        .sticker-50x25 .info-cell {
            width: 27.5mm;
            height: 25mm;
            padding: 1.8mm 1.5mm 1.5mm 0.8mm;
            vertical-align: middle;
            line-height: 1.15;
            overflow: hidden;
        }

        .sticker-50x25 .brand {
            font-size: 6pt;
            font-weight: 700;
            letter-spacing: 0.6pt;
            color: #334155;
            margin-bottom: 0.8mm;
        }

        .sticker-50x25 .kode-aset {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 9pt;
            font-weight: 700;
            color: #020617;
            margin-bottom: 0.8mm;
        }

        .sticker-50x25 .nama-barang {
            font-size: 5.8pt;
            font-weight: 600;
            color: #1e293b;
            max-height: 6.5mm;
            overflow: hidden;
            margin-bottom: 0.8mm;
        }

        .sticker-50x25 .kode-rak {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 5.2pt;
            color: #475569;
        }

        /* =========================================================
         * 2. UKURAN 30 x 15 mm (Perangkat Kecil)
         * ========================================================= */
        .sticker-30x15 {
            display: inline-block;
            vertical-align: top;
            width: 30mm;
            height: 15mm;
            margin: 0 2mm 2mm 0;
            border: 0.2mm dashed #94a3b8;
            overflow: hidden;
            page-break-inside: avoid;
            background: #ffffff;
        }

        .sticker-30x15 table {
            width: 30mm;
            height: 15mm;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .sticker-30x15 .strip-cell {
            width: 2mm;
            height: 15mm;
            padding: 0;
        }

        .sticker-30x15 .qr-cell {
            width: 11.5mm;
            height: 15mm;
            padding: 0.8mm 0.5mm;
            text-align: center;
            vertical-align: middle;
        }

        .sticker-30x15 .qr-img {
            width: 10.5mm;
            height: 10.5mm;
            display: block;
            margin: 0 auto;
        }

        .sticker-30x15 .info-cell {
            width: 16.5mm;
            height: 15mm;
            padding: 1mm 1mm 0.8mm 0.5mm;
            vertical-align: middle;
            line-height: 1.1;
            overflow: hidden;
        }

        .sticker-30x15 .brand {
            font-size: 4pt;
            font-weight: 700;
            letter-spacing: 0.4pt;
            color: #334155;
            margin-bottom: 0.4mm;
        }

        .sticker-30x15 .kode-aset {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 6pt;
            font-weight: 700;
            color: #020617;
            margin-bottom: 0.4mm;
        }

        .sticker-30x15 .nama-barang {
            font-size: 4.2pt;
            color: #1e293b;
            max-height: 3.4mm;
            overflow: hidden;
            margin-bottom: 0.3mm;
        }

        .sticker-30x15 .kode-rak {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 3.8pt;
            color: #475569;
        }

        /* =========================================================
         * 3. UKURAN 20 x 50 mm (Label Bendera Kabel & Adaptor)
         * ========================================================= */
        .sticker-20x50 {
            display: inline-block;
            vertical-align: top;
            width: 20mm;
            height: 50mm;
            margin: 0 2.5mm 3mm 0;
            border: 0.2mm dashed #94a3b8;
            overflow: hidden;
            page-break-inside: avoid;
            background: #ffffff;
        }

        .sticker-20x50 table {
            width: 20mm;
            height: 50mm;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .sticker-20x50 .strip-top {
            height: 2.8mm;
            padding: 0;
        }

        .sticker-20x50 .strip-bottom {
            height: 2.2mm;
            padding: 0;
        }

        .sticker-20x50 .top-half {
            height: 22.5mm;
            padding: 1.2mm 1mm;
            text-align: center;
            vertical-align: middle;
            line-height: 1.1;
        }

        .sticker-20x50 .fold-line {
            height: 0.4mm;
            border-top: 0.25mm dotted #94a3b8;
            padding: 0;
        }

        .sticker-20x50 .bottom-half {
            height: 22.1mm;
            padding: 1.2mm 1mm;
            text-align: center;
            vertical-align: middle;
            line-height: 1.15;
            overflow: hidden;
        }

        .sticker-20x50 .brand {
            font-size: 5.5pt;
            font-weight: 700;
            letter-spacing: 0.5pt;
            color: #334155;
            margin-bottom: 1mm;
        }

        .sticker-20x50 .qr-img {
            width: 14.5mm;
            height: 14.5mm;
            display: block;
            margin: 0 auto;
        }

        .sticker-20x50 .kode-aset {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.5pt;
            font-weight: 700;
            color: #020617;
            margin-bottom: 1mm;
        }

        .sticker-20x50 .nama-barang {
            font-size: 5pt;
            font-weight: 600;
            color: #1e293b;
            max-height: 7.5mm;
            overflow: hidden;
            margin-bottom: 1mm;
        }

        .sticker-20x50 .kode-rak {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 4.8pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="sheet-header">
        <strong>SEWAALAT</strong> — Lembar Cetak Stiker QR ({{ $ukuran }} mm · Skala 100% / Actual Size) ·
        Total: {{ count($stickers) }} stiker · Dicetak: {{ $printedAt }}
    </div>

    <div class="sticker-grid">
        @foreach ($stickers as $sticker)
            @if ($ukuran === '50x25')
                <div class="sticker-50x25">
                    <table>
                        <tr>
                            <td class="strip-cell" style="background-color: {{ $sticker['kode_warna'] }};"></td>
                            <td class="qr-cell">
                                <img src="{{ $sticker['qr_data_uri'] }}" alt="{{ $sticker['kode_aset'] }}" class="qr-img">
                            </td>
                            <td class="info-cell">
                                <div class="brand">SEWAALAT</div>
                                <div class="kode-aset">{{ $sticker['kode_aset'] }}</div>
                                <div class="nama-barang">{{ \Illuminate\Support\Str::limit($sticker['nama_barang'], 34) }}</div>
                                <div class="kode-rak">{{ $sticker['kode_rak'] }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            @elseif ($ukuran === '30x15')
                <div class="sticker-30x15">
                    <table>
                        <tr>
                            <td class="strip-cell" style="background-color: {{ $sticker['kode_warna'] }};"></td>
                            <td class="qr-cell">
                                <img src="{{ $sticker['qr_data_uri'] }}" alt="{{ $sticker['kode_aset'] }}" class="qr-img">
                            </td>
                            <td class="info-cell">
                                <div class="brand">SEWAALAT</div>
                                <div class="kode-aset">{{ $sticker['kode_aset'] }}</div>
                                <div class="nama-barang">{{ \Illuminate\Support\Str::limit($sticker['nama_barang'], 20) }}</div>
                                <div class="kode-rak">{{ \Illuminate\Support\Str::limit($sticker['kode_rak'], 14) }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            @else
                <div class="sticker-20x50">
                    <table>
                        <tr>
                            <td class="strip-top" style="background-color: {{ $sticker['kode_warna'] }};"></td>
                        </tr>
                        <tr>
                            <td class="top-half">
                                <div class="brand">SEWAALAT</div>
                                <img src="{{ $sticker['qr_data_uri'] }}" alt="{{ $sticker['kode_aset'] }}" class="qr-img">
                            </td>
                        </tr>
                        <tr>
                            <td class="fold-line"></td>
                        </tr>
                        <tr>
                            <td class="bottom-half">
                                <div class="kode-aset">{{ $sticker['kode_aset'] }}</div>
                                <div class="nama-barang">{{ \Illuminate\Support\Str::limit($sticker['nama_barang'], 26) }}</div>
                                <div class="kode-rak">{{ \Illuminate\Support\Str::limit($sticker['kode_rak'], 14) }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td class="strip-bottom" style="background-color: {{ $sticker['kode_warna'] }};"></td>
                        </tr>
                    </table>
                </div>
            @endif
        @endforeach
    </div>
</body>
</html>
