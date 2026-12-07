<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pendapatan Sewa — SewaAlat</title>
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
        .summary-value { font-size: 11pt; font-weight: 700; margin-top: 3px; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #1e293b; color: #ffffff; font-size: 8pt; text-align: left; padding: 6px 7px; border: 1px solid #1e293b; }
        table.data td { padding: 5px 7px; border: 1px solid #cbd5e1; font-size: 8pt; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "DejaVu Sans Mono", monospace; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7pt; font-weight: 700; text-transform: uppercase; }
        .badge-green { background: #dcfce7; color: #166534; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .footer { margin-top: 16px; font-size: 7.5pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SEWAALAT</div>
        <div class="title">Laporan Transaksi &amp; Pendapatan Sewa</div>
        <div class="meta">
            Periode:
            <strong>
                {{ $tglMulai ? \Carbon\Carbon::parse($tglMulai)->locale('id')->translatedFormat('d F Y') : 'Awal' }}
                s/d
                {{ $tglSelesai ? \Carbon\Carbon::parse($tglSelesai)->locale('id')->translatedFormat('d F Y') : 'Sekarang' }}
            </strong>
            &nbsp;|&nbsp; Dicetak: {{ $printedAt }}
        </div>
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <div class="summary-label">Total Transaksi</div>
                <div class="summary-value">{{ $summary['jumlah_transaksi'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Pendapatan Sewa Lunas</div>
                <div class="summary-value">Rp {{ number_format($summary['total_lunas'], 0, ',', '.') }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Piutang Belum Bayar</div>
                <div class="summary-value">Rp {{ number_format($summary['total_belum_bayar'], 0, ',', '.') }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Total Denda Terkait</div>
                <div class="summary-value">Rp {{ number_format($summary['total_denda'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 14%;">Kode Transaksi</th>
                <th style="width: 16%;">Penyewa</th>
                <th style="width: 20%;">Barang</th>
                <th style="width: 14%;">Periode Sewa</th>
                <th class="text-center" style="width: 6%;">Qty</th>
                <th class="text-right" style="width: 11%;">Biaya Sewa</th>
                <th class="text-right" style="width: 8%;">Denda</th>
                <th class="text-center" style="width: 7%;">Bayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transaksi as $i => $row)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="mono"><strong>{{ $row->kode_transaksi }}</strong><br><span style="color:#64748b;font-size:7pt;">{{ strtoupper($row->status) }}</span></td>
                    <td>{{ $row->penyewa?->name ?? '-' }}</td>
                    <td>{{ $row->barang?->nama_barang ?? '-' }}</td>
                    <td>
                        {{ $row->tgl_sewa->locale('id')->translatedFormat('d M Y') }} -
                        {{ $row->tgl_kembali_rencana->locale('id')->translatedFormat('d M Y') }}
                        ({{ $row->durasi_hari }} hr)
                    </td>
                    <td class="text-center">{{ $row->jumlah_sewa }}</td>
                    <td class="text-right">Rp {{ number_format((float) $row->total_biaya_sewa, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) ($row->pengembalian?->total_denda ?? 0), 0, ',', '.') }}</td>
                    <td class="text-center">
                        <span class="badge {{ $row->status_pembayaran === 'lunas' ? 'badge-green' : 'badge-amber' }}">
                            {{ $row->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum' }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 16px; color: #64748b;">
                        Tidak ada data transaksi penyewaan pada periode yang dipilih.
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
