<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $document_title }} — {{ $penyewaan->kode_transaksi }}</title>
    <style>
        @page {
            size: a5 portrait;
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 8.2pt;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.4;
        }
        .mono {
            font-family: "DejaVu Sans Mono", monospace;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .bold {
            font-weight: 700;
        }
        .muted {
            color: #475569;
        }
        table.header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1d4ed8;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        table.header-table td {
            vertical-align: middle;
            padding-bottom: 6px;
        }
        .brand {
            font-size: 14pt;
            font-weight: 700;
            letter-spacing: 1pt;
            color: #1d4ed8;
        }
        .doc-title {
            font-size: 9.5pt;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
            text-transform: uppercase;
        }
        .doc-sub {
            font-size: 7.2pt;
            color: #475569;
            margin-top: 1px;
        }
        .qr-cell {
            width: 24mm;
            text-align: right;
        }
        .qr-img {
            width: 20mm;
            height: 20mm;
        }
        .tx-banner {
            width: 100%;
            border-collapse: collapse;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            margin-bottom: 9px;
        }
        .tx-banner td {
            padding: 5px 8px;
            font-size: 7.8pt;
            vertical-align: middle;
        }
        table.info-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 9px -6px;
        }
        table.info-grid td.box {
            width: 50%;
            vertical-align: top;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            background: #ffffff;
        }
        .box-heading {
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            color: #1d4ed8;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
            margin-bottom: 4px;
        }
        table.inner-kv {
            width: 100%;
            border-collapse: collapse;
        }
        table.inner-kv td {
            padding: 1.5px 0;
            font-size: 7.5pt;
            vertical-align: top;
        }
        table.inner-kv td.lbl {
            width: 42%;
            color: #64748b;
        }
        table.inner-kv td.val {
            width: 58%;
            font-weight: 600;
            color: #0f172a;
        }
        .section-heading {
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4pt;
            color: #334155;
            margin: 8px 0 4px 0;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
        }
        table.items th {
            background: #1d4ed8;
            color: #ffffff;
            font-size: 7.2pt;
            text-align: left;
            padding: 4.5px 6px;
            border: 1px solid #1d4ed8;
        }
        table.items td {
            padding: 4.5px 6px;
            font-size: 7.4pt;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        table.items tr:nth-child(even) td {
            background: #f8fafc;
        }
        table.finance {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
            margin-bottom: 8px;
        }
        table.finance td {
            padding: 4px 8px;
            font-size: 7.8pt;
            border-bottom: 1px solid #e2e8f0;
        }
        table.finance tr.grand td {
            background: #eff6ff;
            border-top: 1.5px solid #1d4ed8;
            border-bottom: none;
            font-size: 8.8pt;
            font-weight: 700;
            color: #1e3a8a;
        }
        .badge {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 3px;
            font-size: 6.8pt;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-emerald {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-amber {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-blue {
            background: #dbeafe;
            color: #1e40af;
        }
        .badge-rose {
            background: #ffe4e6;
            color: #9f1239;
        }
        .policy-box {
            border: 1px dashed #94a3b8;
            background: #f8fafc;
            padding: 5px 8px;
            font-size: 7pt;
            color: #475569;
            margin-bottom: 12px;
        }
        table.signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 7.8pt;
            padding: 0 8px;
        }
        .sig-space {
            height: 40px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            padding-top: 3px;
            font-weight: 700;
            color: #0f172a;
        }
        .sig-role {
            font-size: 6.8pt;
            color: #64748b;
        }
        .footer-meta {
            margin-top: 10px;
            font-size: 6.8pt;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <table class="header-table">
        <tr>
            <td>
                <div class="brand">{{ strtoupper($store['nama_toko'] ?? 'SEWAALAT') }}</div>
                <div class="doc-title">{{ $document_title }}</div>
                <div class="doc-sub">
                    {{ $document_subtitle }}
                    @if (! empty($store['alamat_gudang']))
                        &middot; {{ $store['alamat_gudang'] }}
                    @endif
                </div>
            </td>
            <td class="qr-cell">
                <img src="{{ $qr_data_uri }}" alt="QR {{ $penyewaan->kode_transaksi }}" class="qr-img">
            </td>
        </tr>
    </table>

    <!-- Transaction Reference Banner -->
    <table class="tx-banner">
        <tr>
            <td>
                <span class="muted">Kode Transaksi:</span>
                <strong class="mono" style="font-size: 8.8pt;">{{ $penyewaan->kode_transaksi }}</strong>
            </td>
            <td class="text-center">
                <span class="badge {{ $is_returned ? 'badge-emerald' : 'badge-blue' }}">
                    {{ $is_returned ? 'DIKEMBALIKAN' : 'DISETUJUI / DISEWA' }}
                </span>
            </td>
            <td class="text-right muted">
                Dicetak: {{ $printed_at }}
            </td>
        </tr>
    </table>

    <!-- Two-column Party & Schedule Info -->
    <table class="info-grid">
        <tr>
            <td class="box">
                <div class="box-heading">Identitas Pihak</div>
                <table class="inner-kv">
                    <tr>
                        <td class="lbl">Penyewa</td>
                        <td class="val">{{ $penyewaan->penyewa?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">NIK / ID</td>
                        <td class="val mono">{{ $penyewaan->penyewa?->nik_identitas ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">No. HP</td>
                        <td class="val">{{ $penyewaan->penyewa?->no_hp ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Alamat</td>
                        <td class="val" style="font-weight: 400;">{{ $penyewaan->penyewa?->alamat ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Petugas</td>
                        <td class="val">{{ $petugas_name }}</td>
                    </tr>
                </table>
            </td>
            <td class="box">
                <div class="box-heading">Periode &amp; Barang</div>
                <table class="inner-kv">
                    <tr>
                        <td class="lbl">Nama Alat</td>
                        <td class="val">{{ $penyewaan->barang?->nama_barang ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Jumlah</td>
                        <td class="val">{{ $finansial['jumlah_sewa'] }} unit</td>
                    </tr>
                    <tr>
                        <td class="lbl">Tgl Sewa</td>
                        <td class="val">{{ $penyewaan->tgl_sewa->locale('id')->translatedFormat('d F Y') }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Tenggat</td>
                        <td class="val">{{ $penyewaan->tgl_kembali_rencana->locale('id')->translatedFormat('d F Y') }} ({{ $finansial['durasi_hari'] }} hr)</td>
                    </tr>
                    @if ($is_returned && $penyewaan->pengembalian)
                        <tr>
                            <td class="lbl">Tgl Kembali</td>
                            <td class="val">{{ $penyewaan->pengembalian->tgl_kembali->locale('id')->translatedFormat('d F Y') }}</td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <!-- Rincian Item Sewa (Multi-Item / Paket Bundling) -->
    <div class="section-heading">Rincian Item Sewa ({{ count($items) }} item &middot; {{ $finansial['jumlah_sewa'] }} unit)</div>
    <table class="items">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">No</th>
                <th style="width: 41%;">Nama Barang / Paket</th>
                <th style="width: 12%;" class="text-center">Qty</th>
                <th style="width: 18%;" class="text-right">Tarif / Hari</th>
                <th style="width: 22%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $i => $item)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $item['nama_barang'] }}</strong>
                        @if ($item['nama_paket'])
                            <br><span class="muted" style="font-size: 6.5pt;">Paket: {{ $item['nama_paket'] }}</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $item['jumlah'] }}</td>
                    <td class="text-right">Rp {{ number_format($item['tarif_harian'], 0, ',', '.') }}</td>
                    <td class="text-right bold">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Physical Units Table -->
    <div class="section-heading">Daftar Unit Fisik ({{ count($units) }} unit tercatat)</div>
    <table class="items">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">No</th>
                <th style="width: 24%;">Kode Aset</th>
                <th style="width: 25%;">Nomor Seri</th>
                <th style="width: 22%;">Kondisi Keluar</th>
                <th style="width: 22%;">Kondisi Kembali</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($units as $i => $u)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="mono bold">{{ $u['kode_aset'] }}</td>
                    <td class="mono">{{ $u['nomor_seri'] ?? '-' }}</td>
                    <td>{{ ucfirst($u['kondisi_keluar']) }}</td>
                    <td>
                        @if ($is_returned && $u['kondisi_kembali'])
                            <strong>{{ ucfirst($u['kondisi_kembali']) }}</strong>
                            @if ($u['catatan_unit'])
                                <br><span class="muted" style="font-size: 6.6pt;">{{ $u['catatan_unit'] }}</span>
                            @endif
                        @else
                            <span class="muted">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center muted">
                        Barang tipe boks (tanpa pelabelan satuan per unit fisik) — {{ $finansial['jumlah_sewa'] }} unit.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Financial Summary -->
    <div class="section-heading">Rincian Finansial &amp; Jaminan</div>
    <table class="finance">
        <tr>
            <td style="width: 65%;">
                Total Biaya Sewa
                <span class="muted">({{ count($items) }} item &middot; {{ $finansial['durasi_hari'] }} hari &middot; {{ $finansial['jumlah_sewa'] }} unit)</span>
            </td>
            <td class="text-right bold" style="width: 35%;">
                Rp {{ number_format($finansial['total_biaya_sewa'], 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td>Metode &amp; Status Pembayaran</td>
            <td class="text-right">
                <span class="muted" style="margin-right: 4px;">{{ strtoupper($finansial['metode_pembayaran']) }}</span>
                <span class="badge {{ $finansial['status_pembayaran'] === 'lunas' ? 'badge-emerald' : 'badge-amber' }}">
                    {{ $finansial['status_pembayaran'] === 'lunas' ? 'LUNAS' : 'BELUM BAYAR' }}
                </span>
            </td>
        </tr>
        @if ($finansial['jenis_jaminan'] !== 'tanpa_jaminan')
            <tr>
                <td>Jaminan / Deposit</td>
                <td class="text-right bold">
                    {{ $finansial['jenis_jaminan'] === 'deposit_uang' ? 'Deposit Uang Rp '.number_format($finansial['nominal_deposit'], 0, ',', '.') : 'KTP / SIM Asli' }}
                    <span class="muted">({{ strtoupper(str_replace('_', ' ', $finansial['status_deposit'])) }})</span>
                </td>
            </tr>
        @endif
        @if ($is_returned)
            <tr>
                <td>
                    Denda Keterlambatan
                    <span class="muted">({{ $finansial['hari_terlambat'] }} hari terlambat)</span>
                </td>
                <td class="text-right bold" style="color: {{ $finansial['total_denda'] > 0 ? '#9f1239' : '#065f46' }};">
                    Rp {{ number_format($finansial['total_denda'], 0, ',', '.') }}
                </td>
            </tr>
            @if (($finansial['denda_kerusakan'] ?? 0) > 0)
                <tr>
                    <td>
                        Denda Kerusakan / Kehilangan
                        @if (! empty($finansial['keterangan_denda_kerusakan']))
                            <br><span class="muted" style="font-size: 6.8pt;">{{ $finansial['keterangan_denda_kerusakan'] }}</span>
                        @endif
                    </td>
                    <td class="text-right bold" style="color: #9f1239;">
                        Rp {{ number_format($finansial['denda_kerusakan'], 0, ',', '.') }}
                    </td>
                </tr>
            @endif
            @if (($finansial['potongan_deposit'] ?? 0) > 0)
                <tr>
                    <td>Potongan Deposit Jaminan</td>
                    <td class="text-right bold" style="color: #065f46;">
                        - Rp {{ number_format($finansial['potongan_deposit'], 0, ',', '.') }}
                    </td>
                </tr>
            @endif
            @if (($finansial['total_denda'] + ($finansial['denda_kerusakan'] ?? 0)) > 0)
                <tr>
                    <td>Status Pembayaran Denda</td>
                    <td class="text-right">
                        <span class="badge {{ $finansial['status_denda'] === 'lunas' ? 'badge-emerald' : 'badge-rose' }}">
                            {{ $finansial['status_denda'] === 'lunas' ? 'LUNAS' : 'BELUM LUNAS' }}
                        </span>
                    </td>
                </tr>
            @endif
            <tr class="grand">
                <td>TOTAL TAGIHAN AKHIR</td>
                <td class="text-right">Rp {{ number_format($finansial['total_akhir'], 0, ',', '.') }}</td>
            </tr>
        @else
            <tr class="grand">
                <td>TOTAL BIAYA SEWA</td>
                <td class="text-right">Rp {{ number_format($finansial['total_biaya_sewa'], 0, ',', '.') }}</td>
            </tr>
        @endif
    </table>

    @php
        $inspectedUnits = collect($units)->filter(
            fn ($u) => ! empty($u['inspeksi_before']) || ! empty($u['inspeksi_after'])
        );
    @endphp
    @if ($inspectedUnits->isNotEmpty())
        <div class="section-heading">Ringkasan Inspeksi Before &ndash; After</div>
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 18%;">Kode Aset</th>
                    <th style="width: 41%;">Inspeksi Serah Terima (Before)</th>
                    <th style="width: 41%;">Inspeksi Pengembalian (After)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($inspectedUnits as $iu)
                    <tr>
                        <td class="mono bold">{{ $iu['kode_aset'] }}</td>
                        <td>
                            @if (! empty($iu['inspeksi_before']))
                                <strong>{{ ucfirst($iu['inspeksi_before']['kondisi']) }}</strong>
                                @if (! empty($iu['inspeksi_before']['checklist']))
                                    <br><span class="muted" style="font-size: 6.4pt;">
                                        Kelengkapan:
                                        @foreach ($iu['inspeksi_before']['checklist'] as $ck)
                                            {{ $ck['ada'] ? '[✓]' : '[✗]' }} {{ $ck['item'] }}@if (!$loop->last), @endif
                                        @endforeach
                                    </span>
                                @endif
                                @if (! empty($iu['inspeksi_before']['catatan']))
                                    <br><span class="muted" style="font-size: 6.4pt;">Catatan: {{ $iu['inspeksi_before']['catatan'] }}</span>
                                @endif
                                @if (! empty($iu['inspeksi_before']['foto_data_uri']))
                                    <div style="margin-top: 4px;">
                                        <img src="{{ $iu['inspeksi_before']['foto_data_uri'] }}" alt="Before {{ $iu['kode_aset'] }}" style="max-width: 100%; max-height: 22mm; border: 1px solid #cbd5e1;">
                                    </div>
                                @endif
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if (! empty($iu['inspeksi_after']))
                                <strong>{{ ucfirst($iu['inspeksi_after']['kondisi']) }}</strong>
                                @if (! empty($iu['inspeksi_after']['checklist']))
                                    <br><span class="muted" style="font-size: 6.4pt;">
                                        Kelengkapan:
                                        @foreach ($iu['inspeksi_after']['checklist'] as $ck)
                                            {{ $ck['ada'] ? '[✓]' : '[✗]' }} {{ $ck['item'] }}@if (!$loop->last), @endif
                                        @endforeach
                                    </span>
                                @endif
                                @if (! empty($iu['inspeksi_after']['catatan']))
                                    <br><span class="muted" style="font-size: 6.4pt;">Catatan: {{ $iu['inspeksi_after']['catatan'] }}</span>
                                @endif
                                @if (! empty($iu['inspeksi_after']['foto_data_uri']))
                                    <div style="margin-top: 4px;">
                                        <img src="{{ $iu['inspeksi_after']['foto_data_uri'] }}" alt="After {{ $iu['kode_aset'] }}" style="max-width: 100%; max-height: 22mm; border: 1px solid #cbd5e1;">
                                    </div>
                                @endif
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Terms & Policy Note -->
    <div class="policy-box">
        <strong>Ketentuan Sewa &amp; Keterlambatan:</strong>
        {{ $store['footer_struk'] ?? 'Penyewa menyatakan menerima/mengembalikan seluruh unit sesuai daftar di atas.' }}
        @if (! empty($store['no_whatsapp']))
            Hubungi WA Admin: <strong>{{ $store['no_whatsapp'] }}</strong>.
        @endif
    </div>

    <!-- Dual Signature Block -->
    <table class="signatures">
        <tr>
            <td>
                <div>Petugas Operasional,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $petugas_name }}</div>
                <div class="sig-role">Petugas Gudang SewaAlat</div>
            </td>
            <td>
                <div>Penyewa / Penerima,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $penyewaan->penyewa?->name ?? '........................' }}</div>
                <div class="sig-role">
                    {{ $penyewaan->penyewa?->nik_identitas ? 'NIK: '.$penyewaan->penyewa->nik_identitas : 'Penyewa' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-meta">
        Dokumen resmi SewaAlat &middot; {{ $penyewaan->kode_transaksi }} &middot; Dicetak {{ $printed_at }}
    </div>
</body>
</html>
