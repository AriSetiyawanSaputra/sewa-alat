<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $document_title }} — {{ $penyewaan->kode_transaksi }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 4mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 7.5pt;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.35;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .text-left {
            text-align: left;
        }
        .bold {
            font-weight: 700;
        }
        .muted {
            color: #475569;
        }
        .header {
            text-align: center;
            padding-bottom: 6px;
            border-bottom: 1px dashed #334155;
        }
        .brand {
            font-size: 13pt;
            font-weight: 700;
            letter-spacing: 1.4pt;
            color: #059669;
            margin: 0;
        }
        .tagline {
            font-size: 6.5pt;
            color: #475569;
            margin-top: 1px;
        }
        .doc-badge {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 6px;
            border: 1px solid #0f172a;
            font-size: 6.8pt;
            font-weight: 700;
            letter-spacing: 0.4pt;
            text-transform: uppercase;
            background: #f8fafc;
        }
        .qr-block {
            text-align: center;
            padding: 7px 0 6px 0;
            border-bottom: 1px dashed #334155;
        }
        .qr-img {
            width: 24mm;
            height: 24mm;
            display: inline-block;
        }
        .tx-code {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 9pt;
            font-weight: 700;
            letter-spacing: 0.6pt;
            margin-top: 3px;
            color: #0f172a;
        }
        .section {
            padding: 6px 0;
            border-bottom: 1px dashed #94a3b8;
        }
        .section-title {
            font-size: 6.8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            color: #334155;
            margin-bottom: 3px;
        }
        table.kv {
            width: 100%;
            border-collapse: collapse;
        }
        table.kv td {
            padding: 1.2px 0;
            vertical-align: top;
            font-size: 7.2pt;
        }
        table.kv td.label {
            width: 40%;
            color: #475569;
        }
        table.kv td.val {
            width: 60%;
            text-align: right;
            font-weight: 600;
            color: #0f172a;
        }
        table.units {
            width: 100%;
            border-collapse: collapse;
            margin-top: 3px;
        }
        table.units td {
            padding: 2px 0;
            font-size: 7pt;
            vertical-align: top;
            border-top: 1px dotted #cbd5e1;
        }
        table.money {
            width: 100%;
            border-collapse: collapse;
        }
        table.money td {
            padding: 1.5px 0;
            font-size: 7.3pt;
            vertical-align: top;
        }
        table.money tr.total-row td {
            padding-top: 4px;
            margin-top: 3px;
            border-top: 1px solid #0f172a;
            font-size: 8.5pt;
            font-weight: 700;
        }
        .status-pill {
            display: inline-block;
            padding: 1px 5px;
            font-size: 6.5pt;
            font-weight: 700;
            text-transform: uppercase;
            border-radius: 2px;
        }
        .pill-emerald {
            background: #d1fae5;
            color: #065f46;
        }
        .pill-amber {
            background: #fef3c7;
            color: #92400e;
        }
        .pill-rose {
            background: #ffe4e6;
            color: #9f1239;
        }
        .footer {
            padding-top: 7px;
            text-align: center;
            font-size: 6.5pt;
            color: #475569;
            line-height: 1.4;
        }
        .footer-thanks {
            margin-top: 5px;
            font-weight: 700;
            color: #0f172a;
            font-size: 7pt;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="brand" style="color: #1d4ed8;">{{ strtoupper($store['nama_toko'] ?? 'SEWAALAT') }}</div>
        <div class="tagline">{{ $store['tagline_toko'] ?? 'Penyewaan & Pelacakan Inventaris Alat QR' }}</div>
        @if (! empty($store['alamat_gudang']))
            <div class="tagline">{{ $store['alamat_gudang'] }}</div>
        @endif
        @if (! empty($store['no_whatsapp']))
            <div class="tagline">WA: {{ $store['no_whatsapp'] }}</div>
        @endif
        <div class="doc-badge">{{ $document_title }}</div>
    </div>

    <!-- QR & Kode Transaksi -->
    <div class="qr-block">
        <img src="{{ $qr_data_uri }}" alt="QR {{ $penyewaan->kode_transaksi }}" class="qr-img">
        <div class="tx-code">{{ $penyewaan->kode_transaksi }}</div>
        <div class="muted" style="font-size: 6.5pt;">Dicetak: {{ $printed_at }}</div>
    </div>

    <!-- Detail Pihak -->
    <div class="section">
        <div class="section-title">Data Pihak</div>
        <table class="kv">
            <tr>
                <td class="label">Penyewa</td>
                <td class="val">{{ $penyewaan->penyewa?->name ?? '-' }}</td>
            </tr>
            @if ($penyewaan->penyewa?->nik_identitas)
                <tr>
                    <td class="label">NIK / ID</td>
                    <td class="val mono">{{ $penyewaan->penyewa->nik_identitas }}</td>
                </tr>
            @endif
            @if ($penyewaan->penyewa?->no_hp)
                <tr>
                    <td class="label">No. HP</td>
                    <td class="val">{{ $penyewaan->penyewa->no_hp }}</td>
                </tr>
            @endif
            @if ($penyewaan->penyewa?->alamat)
                <tr>
                    <td class="label">Alamat</td>
                    <td class="val" style="font-weight: 400;">{{ \Illuminate\Support\Str::limit($penyewaan->penyewa->alamat, 60) }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Petugas</td>
                <td class="val">{{ $petugas_name }}</td>
            </tr>
        </table>
    </div>

    <!-- Detail Periode -->
    <div class="section">
        <div class="section-title">Periode Sewa</div>
        <table class="kv">
            <tr>
                <td class="label">Tgl Sewa</td>
                <td class="val">{{ $penyewaan->tgl_sewa->locale('id')->translatedFormat('d M Y') }}</td>
            </tr>
            <tr>
                <td class="label">Tenggat Kembali</td>
                <td class="val">{{ $penyewaan->tgl_kembali_rencana->locale('id')->translatedFormat('d M Y') }}</td>
            </tr>
            <tr>
                <td class="label">Durasi</td>
                <td class="val">{{ $finansial['durasi_hari'] }} hari</td>
            </tr>
            @if ($is_returned && $penyewaan->pengembalian)
                <tr>
                    <td class="label">Tgl Kembali Aktual</td>
                    <td class="val">{{ $penyewaan->pengembalian->tgl_kembali->locale('id')->translatedFormat('d M Y') }}</td>
                </tr>
            @endif
        </table>
    </div>

    <!-- Rincian Alat & Unit Fisik -->
    <div class="section">
        <div class="section-title">Rincian Item Sewa ({{ count($items) }} item &middot; {{ $finansial['jumlah_sewa'] }} unit)</div>
        <table class="units" style="margin-top: 2px;">
            @foreach ($items as $item)
                <tr>
                    <td style="width: 62%;">
                        <span class="bold">{{ $item['nama_barang'] }}</span>
                        @if ($item['nama_paket'])
                            <br><span class="muted" style="font-size: 6pt;">Paket: {{ $item['nama_paket'] }}</span>
                        @endif
                        <br><span class="muted" style="font-size: 6.2pt;">
                            {{ $item['jumlah'] }} unit &times; {{ $finansial['durasi_hari'] }} hr &times; Rp {{ number_format($item['tarif_harian'], 0, ',', '.') }}
                        </span>
                    </td>
                    <td class="text-right bold" style="width: 38%; vertical-align: bottom;">
                        Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </table>

        @if (count($units) > 0)
            <div class="section-title" style="margin-top: 6px;">Unit Fisik Terpindai</div>
            <table class="units">
                @foreach ($units as $u)
                    <tr>
                        <td style="width: 55%;">
                            <span class="mono bold">{{ $u['kode_aset'] }}</span>
                            @if ($u['nomor_seri'])
                                <br><span class="muted mono" style="font-size: 6.2pt;">SN: {{ $u['nomor_seri'] }}</span>
                            @endif
                        </td>
                        <td class="text-right" style="width: 45%;">
                            @if ($is_returned && $u['kondisi_kembali'])
                                <span class="muted">Kembali:</span><br>
                                <span class="bold">{{ ucfirst($u['kondisi_kembali']) }}</span>
                            @else
                                <span class="muted">Keluar:</span><br>
                                <span class="bold">{{ ucfirst($u['kondisi_keluar']) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <!-- Rincian Finansial -->
    <div class="section">
        <div class="section-title">Rincian Biaya &amp; Jaminan</div>
        <table class="money">
            <tr>
                <td class="muted">Total Biaya Sewa</td>
                <td class="text-right bold">
                    Rp {{ number_format($finansial['total_biaya_sewa'], 0, ',', '.') }}
                </td>
            </tr>
            <tr>
                <td class="muted">Metode Bayar</td>
                <td class="text-right bold">{{ strtoupper($finansial['metode_pembayaran']) }}</td>
            </tr>
            <tr>
                <td class="muted">Status Bayar Sewa</td>
                <td class="text-right">
                    <span class="status-pill {{ $finansial['status_pembayaran'] === 'lunas' ? 'pill-emerald' : 'pill-amber' }}">
                        {{ $finansial['status_pembayaran'] === 'lunas' ? 'LUNAS' : 'BELUM BAYAR' }}
                    </span>
                </td>
            </tr>
            @if ($finansial['jenis_jaminan'] !== 'tanpa_jaminan')
                <tr>
                    <td class="muted">Jaminan / Deposit</td>
                    <td class="text-right bold">
                        {{ $finansial['jenis_jaminan'] === 'deposit_uang' ? 'Rp '.number_format($finansial['nominal_deposit'], 0, ',', '.') : 'KTP / SIM Asli' }}
                        <br><span class="muted" style="font-size: 6pt;">({{ strtoupper(str_replace('_', ' ', $finansial['status_deposit'])) }})</span>
                    </td>
                </tr>
            @endif

            @if ($is_returned)
                <tr>
                    <td class="muted" style="padding-top: 3px;">
                        Denda Keterlambatan ({{ $finansial['hari_terlambat'] }} hari)
                    </td>
                    <td class="text-right bold" style="vertical-align: bottom; color: {{ $finansial['total_denda'] > 0 ? '#9f1239' : '#065f46' }};">
                        Rp {{ number_format($finansial['total_denda'], 0, ',', '.') }}
                    </td>
                </tr>
                @if (($finansial['denda_kerusakan'] ?? 0) > 0)
                    <tr>
                        <td class="muted">
                            Denda Kerusakan / Hilang
                            @if (! empty($finansial['keterangan_denda_kerusakan']))
                                <br><span style="font-size: 6pt;">({{ \Illuminate\Support\Str::limit($finansial['keterangan_denda_kerusakan'], 55) }})</span>
                            @endif
                        </td>
                        <td class="text-right bold" style="color: #9f1239;">
                            Rp {{ number_format($finansial['denda_kerusakan'], 0, ',', '.') }}
                        </td>
                    </tr>
                @endif
                @if (($finansial['potongan_deposit'] ?? 0) > 0)
                    <tr>
                        <td class="muted">Potongan Deposit</td>
                        <td class="text-right bold" style="color: #065f46;">
                            - Rp {{ number_format($finansial['potongan_deposit'], 0, ',', '.') }}
                        </td>
                    </tr>
                @endif
                @if (($finansial['total_denda'] + ($finansial['denda_kerusakan'] ?? 0)) > 0)
                    <tr>
                        <td class="muted">Status Denda</td>
                        <td class="text-right">
                            <span class="status-pill {{ $finansial['status_denda'] === 'lunas' ? 'pill-emerald' : 'pill-rose' }}">
                                {{ $finansial['status_denda'] === 'lunas' ? 'DENDA LUNAS' : 'BELUM LUNAS' }}
                            </span>
                        </td>
                    </tr>
                @endif
                <tr class="total-row">
                    <td>TOTAL AKHIR</td>
                    <td class="text-right">Rp {{ number_format($finansial['total_akhir'], 0, ',', '.') }}</td>
                </tr>
            @else
                <tr class="total-row">
                    <td>TOTAL SEWA</td>
                    <td class="text-right">Rp {{ number_format($finansial['total_biaya_sewa'], 0, ',', '.') }}</td>
                </tr>
            @endif
        </table>
    </div>

    <!-- Footer Note -->
    <div class="footer">
        <div>
            {{ $store['footer_struk'] ?? 'Penyewa wajib menjaga kelengkapan dan kondisi fisik alat hingga dikembalikan.' }}
        </div>
        <div class="footer-thanks">{{ $store['nama_toko'] ?? 'SEWAALAT' }}</div>
    </div>
</body>
</html>
