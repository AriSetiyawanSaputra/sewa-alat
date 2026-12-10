<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Operasional Petugas — SewaAlat</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: "DejaVu Sans", Helvetica, Arial, sans-serif; font-size: 8.8pt; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 12px; }
        .brand { font-size: 14pt; font-weight: 700; letter-spacing: 0.8pt; color: #1d4ed8; }
        .title { font-size: 11.5pt; font-weight: 700; margin-top: 2px; color: #0f172a; }
        .meta { font-size: 7.8pt; color: #475569; margin-top: 4px; line-height: 1.45; }
        .summary-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 12px -6px; }
        .summary-card { border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 10px; background: #f8fafc; width: 25%; vertical-align: top; }
        .summary-label { font-size: 7pt; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .summary-value { font-size: 11pt; font-weight: 700; margin-top: 3px; color: #0f172a; }
        .summary-sub { font-size: 7pt; color: #475569; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #1d4ed8; color: #ffffff; font-size: 7.6pt; text-align: left; padding: 6px 7px; border: 1px solid #1d4ed8; }
        table.data td { padding: 5px 7px; border: 1px solid #cbd5e1; font-size: 7.8pt; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "DejaVu Sans Mono", monospace; }
        .badge { display: inline-block; padding: 1.5px 5px; border-radius: 3px; font-size: 6.8pt; font-weight: 700; text-transform: uppercase; }
        .badge-emerald { background: #d1fae5; color: #065f46; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .badge-rose { background: #ffe4e6; color: #9f1239; }
        .footer { margin-top: 14px; font-size: 7.4pt; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SEWAALAT</div>
        <div class="title">Laporan Operasional Transaksi Petugas</div>
        <div class="meta">
            Periode Sewa:
            <strong>
                {{ \Carbon\Carbon::parse($filters['tanggal_mulai'])->locale('id')->translatedFormat('d F Y') }}
                s/d
                {{ \Carbon\Carbon::parse($filters['tanggal_selesai'])->locale('id')->translatedFormat('d F Y') }}
            </strong>
            &nbsp;|&nbsp; Filter Status: <strong>{{ strtoupper($filters['status']) }}</strong>
            &nbsp;|&nbsp; Pembayaran: <strong>{{ strtoupper(str_replace('_', ' ', $filters['status_pembayaran'])) }}</strong><br>
            Petugas Pencetak: <strong>{{ $petugasName }}</strong>
            &nbsp;|&nbsp; Dicetak: {{ $printedAt }}
        </div>
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <div class="summary-label">Total Transaksi</div>
                <div class="summary-value">{{ $summary['total_transaksi'] }}</div>
                <div class="summary-sub">
                    {{ $summary['transaksi_disetujui'] }} disewa &middot;
                    {{ $summary['transaksi_dikembalikan'] }} kembali &middot;
                    {{ $summary['transaksi_ditolak'] }} ditolak
                </div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Unit Operasional</div>
                <div class="summary-value">{{ $summary['unit_disewa'] }} / {{ $summary['unit_kembali'] }}</div>
                <div class="summary-sub">Sedang disewa / sudah kembali</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Total Biaya Sewa</div>
                <div class="summary-value" style="color: #065f46;">Rp {{ number_format($summary['total_biaya_sewa'], 0, ',', '.') }}</div>
                <div class="summary-sub">
                    Lunas: Rp {{ number_format($summary['total_biaya_lunas'], 0, ',', '.') }}
                </div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Total Denda</div>
                <div class="summary-value" style="color: {{ $summary['total_denda'] > 0 ? '#9f1239' : '#0f172a' }};">Rp {{ number_format($summary['total_denda'], 0, ',', '.') }}</div>
                <div class="summary-sub">
                    Lunas: Rp {{ number_format($summary['total_denda_lunas'], 0, ',', '.') }}
                </div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 14%;">Kode Transaksi</th>
                <th style="width: 15%;">Penyewa</th>
                <th style="width: 19%;">Barang &amp; Unit</th>
                <th style="width: 15%;">Periode</th>
                <th style="width: 9%;" class="text-center">Status</th>
                <th style="width: 8%;" class="text-center">Bayar</th>
                <th style="width: 9%;" class="text-right">Biaya Sewa</th>
                <th style="width: 7%;" class="text-right">Denda</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transaksi as $i => $row)
                @php
                    $statusBadge = match ($row->status) {
                        'dikembalikan' => 'badge-emerald',
                        'disetujui' => 'badge-blue',
                        'ditolak' => 'badge-rose',
                        default => 'badge-amber',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="mono"><strong>{{ $row->kode_transaksi }}</strong></td>
                    <td>
                        {{ $row->penyewa?->name ?? '-' }}
                        @if ($row->penyewa?->no_hp)
                            <br><span style="font-size: 6.8pt; color: #64748b;">{{ $row->penyewa->no_hp }}</span>
                        @endif
                    </td>
                    <td>
                        {{ $row->barang?->nama_barang ?? '-' }} ({{ $row->jumlah_sewa }} unit)
                        @if ($row->units->count() > 0)
                            <br><span class="mono" style="font-size: 6.6pt; color: #475569;">
                                {{ $row->units->map(fn ($u) => $u->unit?->kode_aset)->filter()->implode(', ') }}
                            </span>
                        @endif
                    </td>
                    <td>
                        {{ $row->tgl_sewa->locale('id')->translatedFormat('d M Y') }} –
                        {{ $row->tgl_kembali_rencana->locale('id')->translatedFormat('d M Y') }}
                        ({{ $row->durasi_hari }} hr)
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $statusBadge }}">{{ strtoupper($row->status) }}</span>
                    </td>
                    <td class="text-center">
                        @if ($row->status === 'ditolak')
                            <span style="color: #64748b;">-</span>
                        @else
                            <span class="badge {{ $row->status_pembayaran === 'lunas' ? 'badge-emerald' : 'badge-amber' }}">
                                {{ $row->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum' }}
                            </span>
                        @endif
                    </td>
                    <td class="text-right">Rp {{ number_format((float) $row->total_biaya_sewa, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) ($row->pengembalian?->total_denda ?? 0), 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 16px; color: #64748b;">
                        Tidak ada transaksi operasional pada periode dan filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Laporan Operasional Petugas SewaAlat &middot; Dicetak pada {{ $printedAt }}.
    </div>
</body>
</html>
