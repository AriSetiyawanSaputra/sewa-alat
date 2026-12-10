<?php

namespace App\Services;

use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;
use App\Notifications\SewaNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    public function notifyNewRental(Penyewaan $penyewaan): void
    {
        $penyewaan->loadMissing('penyewa:id,name');
        $penyewaName = $penyewaan->penyewa?->name ?? 'Penyewa';

        $recipients = User::query()
            ->whereIn('role', ['admin', 'petugas'])
            ->where('is_active', true)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        foreach ($recipients as $recipient) {
            $url = $recipient->isPetugas()
                ? route('petugas.antrean.show', $penyewaan->id_penyewaan)
                : route('dashboard');

            $recipient->notify(new SewaNotification(
                title: 'Pengajuan Sewa Baru',
                message: "{$penyewaName} mengajukan transaksi {$penyewaan->kode_transaksi} ({$penyewaan->jumlah_sewa} unit).",
                category: 'penyewaan',
                url: $url,
                meta: [
                    'id_penyewaan' => $penyewaan->id_penyewaan,
                    'kode_transaksi' => $penyewaan->kode_transaksi,
                ],
            ));
        }
    }

    public function notifyPaymentProofUploaded(Penyewaan $penyewaan): void
    {
        $penyewaan->loadMissing('penyewa:id,name');
        $penyewaName = $penyewaan->penyewa?->name ?? 'Penyewa';

        $recipients = User::query()
            ->whereIn('role', ['admin', 'petugas'])
            ->where('is_active', true)
            ->get();

        foreach ($recipients as $recipient) {
            $url = $recipient->isPetugas()
                ? route('petugas.antrean.show', $penyewaan->id_penyewaan)
                : route('dashboard');

            $recipient->notify(new SewaNotification(
                title: 'Bukti Pembayaran Diunggah',
                message: "{$penyewaName} mengunggah bukti pembayaran untuk {$penyewaan->kode_transaksi}. Menunggu verifikasi.",
                category: 'pembayaran',
                url: $url,
                meta: [
                    'id_penyewaan' => $penyewaan->id_penyewaan,
                    'kode_transaksi' => $penyewaan->kode_transaksi,
                ],
            ));
        }
    }

    public function notifyRentalApproved(Penyewaan $penyewaan): void
    {
        $penyewaan->loadMissing('penyewa');
        if ($penyewaan->penyewa === null) {
            return;
        }

        $penyewaan->penyewa->notify(new SewaNotification(
            title: 'Penyewaan Disetujui',
            message: "Transaksi {$penyewaan->kode_transaksi} telah disetujui dan diserahterimakan. Tenggat kembali: {$penyewaan->tgl_kembali_rencana->format('d/m/Y')}.",
            category: 'penyewaan',
            url: route('penyewa.penyewaan.index'),
            meta: [
                'id_penyewaan' => $penyewaan->id_penyewaan,
                'kode_transaksi' => $penyewaan->kode_transaksi,
            ],
        ));
    }

    public function notifyRentalRejected(Penyewaan $penyewaan): void
    {
        $penyewaan->loadMissing('penyewa');
        if ($penyewaan->penyewa === null) {
            return;
        }

        $alasan = $penyewaan->catatan_penolakan ?: 'Tidak ada catatan tambahan.';

        $penyewaan->penyewa->notify(new SewaNotification(
            title: 'Pengajuan Sewa Ditolak',
            message: "Transaksi {$penyewaan->kode_transaksi} ditolak. Alasan: {$alasan}",
            category: 'penyewaan',
            url: route('penyewa.penyewaan.index', ['status' => 'ditolak']),
            meta: [
                'id_penyewaan' => $penyewaan->id_penyewaan,
                'kode_transaksi' => $penyewaan->kode_transaksi,
            ],
        ));
    }

    public function notifyPaymentVerified(Penyewaan $penyewaan, bool $approved): void
    {
        $penyewaan->loadMissing('penyewa');
        if ($penyewaan->penyewa === null) {
            return;
        }

        $title = $approved ? 'Pembayaran Terverifikasi' : 'Bukti Pembayaran Ditolak';
        $message = $approved
            ? "Pembayaran transaksi {$penyewaan->kode_transaksi} telah diverifikasi dan berstatus LUNAS."
            : "Bukti pembayaran {$penyewaan->kode_transaksi} ditolak. Alasan: ".($penyewaan->catatan_verifikasi_bayar ?: 'Mohon unggah ulang bukti yang valid.');

        $penyewaan->penyewa->notify(new SewaNotification(
            title: $title,
            message: $message,
            category: 'pembayaran',
            url: route('penyewa.penyewaan.index'),
            meta: [
                'id_penyewaan' => $penyewaan->id_penyewaan,
                'kode_transaksi' => $penyewaan->kode_transaksi,
            ],
        ));
    }

    public function notifyReturnCompleted(Penyewaan $penyewaan, Pengembalian $pengembalian): void
    {
        $penyewaan->loadMissing('penyewa');
        if ($penyewaan->penyewa === null) {
            return;
        }

        $dendaTelat = (float) $pengembalian->total_denda;
        $dendaKerusakan = (float) $pengembalian->denda_kerusakan;
        $totalDenda = $dendaTelat + $dendaKerusakan;

        $dendaNote = $totalDenda > 0
            ? ' Total denda (telat & kerusakan): Rp '.number_format($totalDenda, 0, ',', '.').'.'
            : ' Pengembalian tepat waktu dan tanpa biaya kerusakan.';

        $penyewaan->penyewa->notify(new SewaNotification(
            title: 'Pengembalian Alat Selesai',
            message: "Pengembalian transaksi {$penyewaan->kode_transaksi} telah tercatat.{$dendaNote}",
            category: 'pengembalian',
            url: route('penyewa.penyewaan.index', ['status' => 'dikembalikan']),
            meta: [
                'id_penyewaan' => $penyewaan->id_penyewaan,
                'kode_transaksi' => $penyewaan->kode_transaksi,
                'total_denda' => $dendaTelat,
                'denda_kerusakan' => $dendaKerusakan,
            ],
        ));
    }

    public function notifyKycSubmitted(User $penyewa): void
    {
        $recipients = User::query()
            ->whereIn('role', ['admin', 'petugas'])
            ->where('is_active', true)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new SewaNotification(
            title: 'Pengajuan Verifikasi KYC',
            message: "{$penyewa->name} mengajukan verifikasi identitas (KYC) dan menunggu peninjauan.",
            category: 'kyc',
            url: route('admin.users.index', ['kyc_status' => 'menunggu_verifikasi']),
            meta: ['user_id' => $penyewa->id],
        ));
    }

    public function notifyKycReviewed(User $penyewa, bool $approved): void
    {
        $title = $approved ? 'Verifikasi KYC Disetujui' : 'Verifikasi KYC Ditolak';
        $message = $approved
            ? 'Identitas KYC akun Anda telah terverifikasi. Anda dapat bertransaksi dengan aman.'
            : 'Pengajuan KYC Anda ditolak. Catatan: '.($penyewa->kyc_catatan ?: 'Mohon perbarui data & unggah ulang foto identitas.');

        $penyewa->notify(new SewaNotification(
            title: $title,
            message: $message,
            category: 'kyc',
            url: route('profile.edit'),
            meta: ['kyc_status' => $penyewaanStatus = $penyewa->kyc_status],
        ));
    }

    /**
     * Build compact summary payload for Inertia shared props.
     *
     * @return array{
     *     unread_count: int,
     *     items: list<array{
     *         id: string,
     *         title: string,
     *         message: string,
     *         category: string,
     *         url: string|null,
     *         read_at: string|null,
     *         created_at: string|null,
     *     }>
     * }
     */
    public function summaryForUser(User $user, int $limit = 10): array
    {
        $unreadCount = $user->unreadNotifications()->count();

        $items = $user->notifications()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function (DatabaseNotification $notification): array {
                /** @var array<string, mixed> $data */
                $data = is_array($notification->data) ? $notification->data : [];

                return [
                    'id' => (string) $notification->id,
                    'title' => (string) ($data['title'] ?? 'Notifikasi'),
                    'message' => (string) ($data['message'] ?? ''),
                    'category' => (string) ($data['category'] ?? 'sistem'),
                    'url' => isset($data['url']) && is_string($data['url']) ? $data['url'] : null,
                    'read_at' => $notification->read_at?->toISOString(),
                    'created_at' => $notification->created_at?->toISOString(),
                ];
            })
            ->values()
            ->all();

        return [
            'unread_count' => $unreadCount,
            'items' => $items,
        ];
    }

    public function markAsRead(User $user, string $notificationId): bool
    {
        /** @var DatabaseNotification|null $notification */
        $notification = $user->notifications()->where('id', $notificationId)->first();
        if ($notification === null) {
            return false;
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return true;
    }

    public function markAllAsRead(User $user): void
    {
        $user->unreadNotifications->markAsRead();
    }
}
