<?php

namespace App\Services;

use App\Models\Penyewaan;
use Carbon\Carbon;

class WhatsappReminderService
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    /**
     * Normalize Indonesian phone numbers (e.g. 0812-3456-7890 -> 6281234567890).
     */
    public function normalizePhone(?string $phone): ?string
    {
        if (! is_string($phone) || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (strlen($digits) < 9 || strlen($digits) > 16) {
            return null;
        }

        return $digits;
    }

    /**
     * Build a pre-filled 1-click WhatsApp reminder link for a rental transaction.
     */
    public function buildReminderUrl(Penyewaan $penyewaan): ?string
    {
        $penyewaan->loadMissing(['penyewa', 'barang', 'items.barang', 'pengembalian']);

        $rawPhone = $penyewaan->penyewa?->effectiveWhatsapp();
        $normalized = $this->normalizePhone($rawPhone);

        if ($normalized === null) {
            return null;
        }

        $message = $this->buildReminderMessage($penyewaan);

        return 'https://wa.me/'.$normalized.'?text='.rawurlencode($message);
    }

    public function buildReminderMessage(Penyewaan $penyewaan): string
    {
        $penyewaan->loadMissing(['penyewa', 'barang', 'items.barang', 'pengembalian']);

        $namaToko = (string) $this->settingService->get('nama_toko', 'SewaAlat');
        $namaPenyewa = $penyewaan->penyewa?->name ?? 'Pelanggan';
        $tenggat = Carbon::parse($penyewaan->tgl_kembali_rencana->toDateString());
        $today = now()->startOfDay();
        $hariTerlambat = max(0, (int) $tenggat->diffInDays($today, false));

        $daftarAlat = $penyewaan->items->isNotEmpty()
            ? $penyewaan->items
                ->map(fn ($item): string => '- '.($item->barang?->nama_barang ?? 'Alat')." ({$item->jumlah} unit)")
                ->implode("\n")
            : '- '.($penyewaan->barang?->nama_barang ?? 'Alat')." ({$penyewaan->jumlah_sewa} unit)";

        $biayaSewa = (float) $penyewaan->total_biaya_sewa;
        $dendaTelat = $penyewaan->pengembalian !== null
            ? (float) $penyewaan->pengembalian->total_denda
            : $this->estimateRunningLateFine($penyewaan, $hariTerlambat);
        $dendaKerusakan = (float) ($penyewaan->pengembalian?->denda_kerusakan ?? $penyewaan->denda_kerusakan ?? 0);

        $sisaTagihan = 0.0;
        if ($penyewaan->status_pembayaran !== 'lunas') {
            $sisaTagihan += $biayaSewa;
        }
        if ($penyewaan->pengembalian === null || $penyewaan->pengembalian->status_denda !== 'lunas') {
            $sisaTagihan += $dendaTelat + $dendaKerusakan;
        }

        $statusLine = $hariTerlambat > 0 && $penyewaan->status === 'disetujui'
            ? "Status: TERLAMBAT {$hariTerlambat} hari (tenggat {$tenggat->format('d/m/Y')})"
            : "Tenggat Kembali: {$tenggat->format('d/m/Y')}";

        $lines = [
            "Halo {$namaPenyewa},",
            "Ini pengingat transaksi penyewaan dari *{$namaToko}*.",
            '',
            "Kode Transaksi: *{$penyewaan->kode_transaksi}*",
            $statusLine,
            "Daftar Alat:\n{$daftarAlat}",
            '',
            'Total Biaya Sewa: Rp '.number_format($biayaSewa, 0, ',', '.').' ('.($penyewaan->status_pembayaran === 'lunas' ? 'LUNAS' : 'BELUM BAYAR').')',
        ];

        if ($dendaTelat > 0) {
            $lines[] = 'Denda Keterlambatan: Rp '.number_format($dendaTelat, 0, ',', '.');
        }
        if ($dendaKerusakan > 0) {
            $lines[] = 'Denda Kerusakan: Rp '.number_format($dendaKerusakan, 0, ',', '.');
        }
        if ($sisaTagihan > 0) {
            $lines[] = '*Estimasi Sisa Tagihan: Rp '.number_format($sisaTagihan, 0, ',', '.').'*';
        }

        $lines[] = '';
        $lines[] = 'Mohon konfirmasi pengembalian/pembayaran. Terima kasih.';

        return implode("\n", $lines);
    }

    private function estimateRunningLateFine(Penyewaan $penyewaan, int $hariTerlambat): float
    {
        if ($hariTerlambat <= 0 || $penyewaan->status !== 'disetujui') {
            return 0.0;
        }

        if ($penyewaan->items->isNotEmpty()) {
            $total = 0.0;
            foreach ($penyewaan->items as $item) {
                $rate = (float) ($item->barang?->denda_per_hari ?? 0);
                $total += $hariTerlambat * (int) $item->jumlah * $rate;
            }

            return round($total, 2);
        }

        $rate = (float) ($penyewaan->barang?->denda_per_hari ?? 0);

        return round($hariTerlambat * (int) $penyewaan->jumlah_sewa * $rate, 2);
    }
}
