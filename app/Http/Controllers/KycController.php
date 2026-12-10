<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewKycRequest;
use App\Http\Requests\SubmitKycRequest;
use App\Http\Requests\UpdateBlacklistRequest;
use App\Models\User;
use App\Services\KycService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class KycController extends Controller
{
    public function __construct(
        private readonly KycService $kycService,
    ) {}

    public function submit(SubmitKycRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->kycService->submitKyc(
            $user,
            $request->validated(),
            $request->file('kyc_foto'),
        );

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Dokumen KYC berhasil dikirim dan sedang menunggu verifikasi.');
    }

    public function review(ReviewKycRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('reviewKyc', $user);

        /** @var User $reviewer */
        $reviewer = $request->user();
        $validated = $request->validated();

        $updated = $this->kycService->reviewKyc(
            $user,
            $reviewer,
            (string) $validated['keputusan'],
            isset($validated['kyc_catatan']) ? (string) $validated['kyc_catatan'] : null,
        );

        $label = $updated->kyc_status === 'terverifikasi' ? 'Terverifikasi' : 'Ditolak';

        return redirect()
            ->back()
            ->with('success', "Status KYC {$updated->name} berhasil diperbarui menjadi {$label}.");
    }

    public function updateBlacklist(UpdateBlacklistRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('manageBlacklist', $user);

        /** @var User $admin */
        $admin = $request->user();
        $validated = $request->validated();

        $updated = $this->kycService->setBlacklist(
            $user,
            $admin,
            (bool) $validated['is_blacklisted'],
            isset($validated['blacklist_alasan']) ? (string) $validated['blacklist_alasan'] : null,
        );

        $message = $updated->is_blacklisted
            ? "Akun {$updated->name} berhasil ditangguhkan (Blacklist)."
            : "Akun {$updated->name} berhasil dipulihkan dari daftar hitam.";

        return redirect()
            ->back()
            ->with('success', $message);
    }
}
