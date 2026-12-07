<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Inventaris &amp; Kondisi Aset — SewaAlat</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: "DejaVu Sans", Helvetica, Arial, sans-serif; font-size: 9pt; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .brand { font-size: 14pt; font-weight: 700; letter-spacing: 0.8pt; color: #1d4ed8; }
        .title { font-size: 12pt; font-weight: 700; margin-top: 2px; }
        .meta { font-size: 8pt; color: #475569; margin-top: 4px; }
        .summary-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 14px -6px; }
        .summary-card { border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 10px; background: #f8fafc; }
        .summary-label { font-size: 7.5pt; color: #64748b; text-transform: uppercase; }
        .summary-value { font-size: 11pt; font-weight: 700; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #1e293b; color: #ffffff; font-size: 8pt; text-align: left; padding: 6px 7px; border: 1px solid #1e293b; }
        table.data td { padding: 5px 7px; border: 1px solid #cbd5e1; font-size: 8pt; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "DejaVu Sans Mono", monospace; }
        .color-dot { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: 4px; vertical-align: middle; }
        .footer { margin-top: 16px; font-size: 7.5pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SEWAALAT</div>
        <div class="title">Laporan Inventaris &amp; Kondisi Aset Fisik</div>
        <div class="meta">
            Lokasi Gudang: <strong>{{ $filterLokasi ?: 'Semua Gudang' }}</strong>
            &nbsp;|&nbsp; Status Unit: <strong>{{ $filterStatus ? strtoupper($filterStatus) : 'Semua Status' }}</strong>
            &nbsp;|&nbsp; Dicetak: {{ $printedAt }}
        </div>
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <div class="summary-label">Total Unit</div>
                <div class="summary-value">{{ $summary['total'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Tersedia</div>
                <div class="summary-value" style="color:#166534;">{{ $summary['tersedia'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Dipinjam</div>
                <div class="summary-value" style="color:#1e40af;">{{ $summary['dipinjam'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Rusak</div>
                <div class="summary-value" style="color:#b45309;">{{ $summary['rusak'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Hilang</div>
                <div class="summary-value" style="color:#991b1b;">{{ $summary['hilang'] }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 11%;">Kode Aset</th>
                <th style="width: 12%;">Kategori</th>
                <th style="width: 23%;">Nama Barang</th>
                <th style="width: 13%;">Nomor Seri</th>
                <th style="width: 15%;">Gudang / Rak</th>
                <th class="text-center" style="width: 8%;">Status</th>
                <th class="text-center" style="width: 14%;">Kondisi Fisik</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($units as $i => $unit)
                @php
                    $kategori = $unit->barang?->kategori;
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="mono">
                        <span class="color-dot" style="background-color: {{ $kategori?->kode_warna ?? '#2563EB' }};"></span>
                        <strong>{{ $unit->kode_aset }}</strong>
                    </td>
                    <td>{{ $kategori?->kode_kategori ?? '-' }} — {{ $kategori?->nama_kategori ?? '-' }}</td>
                    <td>{{ $unit->barang?->nama_barang ?? '-' }}</td>
                    <td class="mono">{{ $unit->nomor_seri ?? '-' }}</td>
                    <td>{{ $unit->lokasi_gudang }} @if($unit->kode_rak) / <span class="mono">{{ $unit->kode_rak }}</span> @endif</td>
                    <td class="text-center">{{ strtoupper($unit->status_unit) }}</td>
                    <td class="text-center">{{ ucwords($unit->kondisi_fisik) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 16px; color: #64748b;">
                        Tidak ada unit fisik yang cocok dengan filter laporan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan otomatis oleh sistem SewaAlat pada {{ $printedAt }}.
    </div>
</body>
</html>
