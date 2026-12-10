<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KycService
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Save penyewa KYC profile fields and store identity document securely on private `local` disk.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitKyc(User $user, array $data, ?UploadedFile $kycFoto = null): User
    {
        $updated = DB::transaction(function () use ($user, $data, $kycFoto): User {
            /** @var User $locked */
            $locked = User::query()
                ->where('id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newPath = $locked->kyc_foto_path;
            if ($kycFoto !== null) {
                if (is_string($locked->kyc_foto_path) && $locked->kyc_foto_path !== '') {
                    Storage::disk('local')->delete($locked->kyc_foto_path);
                }

                $ext = strtolower($kycFoto->getClientOriginalExtension() ?: $kycFoto->extension() ?: 'jpg');
                $filename = 'kyc_'.$locked->id.'_'.Str::uuid()->toString().'.'.$ext;
                $newPath = $kycFoto->storeAs('kyc', $filename, 'local');
            }

            if (! is_string($newPath) || $newPath === '') {
                throw ValidationException::withMessages([
                    'kyc_foto' => 'Foto KTP / kartu identitas wajib diunggah untuk mengajukan verifikasi KYC.',
                ]);
            }

            $noWhatsapp = trim((string) ($data['no_whatsapp'] ?? ''));

            $locked->update([
                'nik_identitas' => trim((string) $data['nik_identitas']),
                'no_whatsapp' => $noWhatsapp,
                'no_hp' => $locked->no_hp ?: $noWhatsapp,
                'alamat' => trim((string) $data['alamat']),
                'kyc_foto_path' => $newPath,
                'kyc_status' => 'menunggu_verifikasi',
                'kyc_catatan' => null,
            ]);

            return $locked->refresh();
        });

        $this->notificationService->notifyKycSubmitted($updated);

        return $updated;
    }

    /**
     * Review penyewa KYC submission by Admin or Petugas.
     */
    public function reviewKyc(
        User $targetUser,
        User $reviewer,
        string $keputusan,
        ?string $catatan = null,
    ): User {
        if (! in_array($keputusan, ['terverifikasi', 'ditolak'], true)) {
            throw ValidationException::withMessages([
                'keputusan' => 'Keputusan review KYC tidak valid.',
            ]);
        }

        $trimmedNote = is_string($catatan) ? trim($catatan) : '';
        if ($keputusan === 'ditolak' && $trimmedNote === '') {
            throw ValidationException::withMessages([
                'kyc_catatan' => 'Catatan alasan penolakan KYC wajib diisi.',
            ]);
        }

        $updated = DB::transaction(function () use ($targetUser, $keputusan, $trimmedNote): User {
            /** @var User $locked */
            $locked = User::query()
                ->where('id', $targetUser->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'kyc_status' => $keputusan,
                'kyc_catatan' => $trimmedNote !== '' ? $trimmedNote : null,
            ]);

            return $locked->refresh();
        });

        $this->notificationService->notifyKycReviewed($updated, $keputusan === 'terverifikasi');

        return $updated;
    }

    /**
     * Suspend / blacklist or restore a user account (Admin only).
     */
    public function setBlacklist(User $targetUser, User $admin, bool $blacklist, ?string $alasan = null): User
    {
        if ($targetUser->id === $admin->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat memasukkan akun Anda sendiri ke daftar hitam.',
            ]);
        }

        if ($targetUser->isAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'Akun administrator tidak dapat dimasukkan ke daftar hitam.',
            ]);
        }

        $trimmedReason = is_string($alasan) ? trim($alasan) : '';
        if ($blacklist && $trimmedReason === '') {
            throw ValidationException::withMessages([
                'blacklist_alasan' => 'Alasan pemblokiran / blacklist wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($targetUser, $blacklist, $trimmedReason): User {
            /** @var User $locked */
            $locked = User::query()
                ->where('id', $targetUser->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->update([
                'is_blacklisted' => $blacklist,
                'blacklist_alasan' => $blacklist ? $trimmedReason : null,
                'suspended_at' => $blacklist ? now() : null,
            ]);

            return $locked->refresh();
        });
    }
}
