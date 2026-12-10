<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateDepositRequest;
use App\Http\Requests\VerifyBuktiBayarRequest;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\PenyewaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TransaksiPembayaranController extends Controller
{
    public function __construct(
        private readonly PenyewaanService $penyewaanService,
    ) {}

    public function verifyBuktiBayar(VerifyBuktiBayarRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('verifyBuktiBayar', $penyewaan);

        /** @var User $petugas */
        $petugas = $request->user();
        $validated = $request->validated();

        $updated = $this->penyewaanService->verifyBuktiBayar(
            $penyewaan,
            $petugas,
            (string) $validated['keputusan'],
            isset($validated['catatan_verifikasi_bayar']) ? (string) $validated['catatan_verifikasi_bayar'] : null,
        );

        $statusLabel = $updated->status_verifikasi_bayar === 'terverifikasi'
            ? 'Terverifikasi (Lunas)'
            : 'Ditolak';

        return redirect()
            ->back()
            ->with('success', "Bukti pembayaran {$updated->kode_transaksi} ditandai {$statusLabel}.");
    }

    public function updateDeposit(UpdateDepositRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('manageDeposit', $penyewaan);

        $updated = $this->penyewaanService->updateDeposit($penyewaan, $request->validated());

        return redirect()
            ->back()
            ->with('success', "Data jaminan/deposit transaksi {$updated->kode_transaksi} berhasil diperbarui.");
    }
}
