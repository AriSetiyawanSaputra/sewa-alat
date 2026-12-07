<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Stock Opname #{{ $opname->id_opname }} — SewaAlat</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: "DejaVu Sans", Helvetica, Arial, sans-serif; font-size: 9pt; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .brand { font-size: 14pt; font-weight: 700; letter-spacing: 0.8pt; color: #1d4ed8; }
        .title { font-size: 12pt; font-weight: 700; margin-top: 2px; }
        .meta { font-size: 8pt; color: #475569; margin-top: 4px; line-height: 1.5; }
        .summary-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 14px -6px; }
        .summary-card { border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 10px; background: #f8fafc; }
        .summary-label { font-size: 7.5pt; color: #64748b; text-transform: uppercase; }
        .summary-value { font-size: 11pt; font-weight: 700; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #1e293b; color: #ffffff; font-size: 8pt; text-align: left; padding: 6px 7px; border: 1px solid #1e293b; }
        table.data td { padding: 5px 7px; border: 1px solid #cbd5e1; font-size: 8pt; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center; }
        .mono { font-family: "DejaVu Sans Mono", monospace; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7pt; font-weight: 700; text-transform: uppercase; }
        .badge-cocok { background: #dcfce7; color: #166534; }
        .badge-salah { background: #fef3c7; color: #92400e; }
        .badge-hilang { background: #fee2e2; color: #991b1b; }
        .notes { margin-top: 10px; padding: 8px 10px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 8pt; }
        .signatures { width: 100%; margin-top: 26px; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; vertical-align: top; font-size: 8.5pt; }
        .sig-space { height: 52px; }
        .footer { margin-top: 16px; font-size: 7.5pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SEWAALAT</div>
        <div class="title">Berita Acara Stock Opname Gudang #{{ $opname->id_opname }}</div>
        <div class="meta">
            Lokasi Gudang: <strong>{{ $opname->lokasi_gudang }}</strong>
            &nbsp;|&nbsp; Tanggal Opname: <strong>{{ $opname->tgl_opname->locale('id')->translatedFormat('d F Y') }}</strong><br>
            Petugas Pelaksana: <strong>{{ $opname->petugas?->name ?? '-' }}</strong>
            &nbsp;|&nbsp; Status Sesi: <strong>{{ strtoupper($opname->status) }}</strong>
            &nbsp;|&nbsp; Dicetak: {{ $printedAt }}
        </div>
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <div class="summary-label">Total Diperiksa</div>
                <div class="summary-value">{{ $summary['total'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Cocok</div>
                <div class="summary-value" style="color:#166534;">{{ $summary['cocok'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Salah Lokasi</div>
                <div class="summary-value" style="color:#92400e;">{{ $summary['salah_lokasi'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Hilang / Tidak Ditemukan</div>
                <div class="summary-value" style="color:#991b1b;">{{ $summary['hilang'] }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 14%;">Kode Aset</th>
                <th style="width: 28%;">Nama Barang</th>
                <th style="width: 21%;">Lokasi Terdaftar</th>
                <th class="text-center" style="width: 15%;">Temuan</th>
                <th class="text-center" style="width: 17%;">Waktu Scan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($opname->details as $i => $detail)
                @php
                    $badgeClass = match ($detail->status_temuan) {
                        'cocok' => 'badge-cocok',
                        'salah_lokasi' => 'badge-salah',
                        default => 'badge-hilang',
                    };
                    $temuanLabel = match ($detail->status_temuan) {
                        'cocok' => 'Cocok',
                        'salah_lokasi' => 'Salah Lokasi',
                        default => 'Hilang',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="mono"><strong>{{ $detail->unit?->kode_aset ?? '-' }}</strong></td>
                    <td>{{ $detail->unit?->barang?->nama_barang ?? '-' }}</td>
                    <td>
                        {{ $detail->unit?->lokasi_gudang ?? '-' }}
                        @if ($detail->unit?->kode_rak)
                            (<span class="mono">{{ $detail->unit->kode_rak }}</span>)
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ $temuanLabel }}</span>
                    </td>
                    <td class="text-center">
                        {{ $detail->waktu_scan ? $detail->waktu_scan->locale('id')->translatedFormat('d M Y H:i') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 16px; color: #64748b;">
                        Belum ada rincian temuan pada sesi stock opname ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($opname->catatan)
        <div class="notes">
            <strong>Catatan Petugas:</strong> {{ $opname->catatan }}
        </div>
    @endif

    <table class="signatures">
        <tr>
            <td>
                Petugas Pelaksana,
                <div class="sig-space"></div>
                <strong>( {{ $opname->petugas?->name ?? '........................' }} )</strong>
            </td>
            <td>
                Mengetahui, Admin / Owner,
                <div class="sig-space"></div>
                <strong>( ................................. )</strong>
            </td>
        </tr>
    </table>

    <div class="footer">
        Berita Acara Resmi SewaAlat — Dicetak pada {{ $printedAt }}.
    </div>
</body>
</html>
