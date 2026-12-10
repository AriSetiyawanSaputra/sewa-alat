<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MasterDataService
{
    public function __construct(
        private readonly UnitBarangService $unitBarangService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data): User
    {
        return User::query()->create([
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'nik_identitas' => $this->nullIfBlank($data['nik_identitas'] ?? null),
            'password' => $data['password'],
            'role' => $data['role'],
            'no_hp' => $this->nullIfBlank($data['no_hp'] ?? null),
            'alamat' => $this->nullIfBlank($data['alamat'] ?? null),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data, User $actor): User
    {
        $isActive = (bool) ($data['is_active'] ?? $user->is_active);

        if ($user->id === $actor->id && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $payload = [
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'nik_identitas' => $this->nullIfBlank($data['nik_identitas'] ?? null),
            'role' => $user->id === $actor->id ? $user->role : $data['role'],
            'no_hp' => $this->nullIfBlank($data['no_hp'] ?? null),
            'alamat' => $this->nullIfBlank($data['alamat'] ?? null),
            'is_active' => $isActive,
        ];

        if (is_string($data['password'] ?? null) && trim($data['password']) !== '') {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        return $user->refresh();
    }

    public function toggleUserActive(User $user, User $actor): User
    {
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat mengubah status aktif akun Anda sendiri.',
            ]);
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        return $user->refresh();
    }

    public function deleteUser(User $user, User $actor): void
    {
        if ($user->id === $actor->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        if ($user->penyewaan()->exists() || $user->penyewaanDiproses()->exists() || $user->pengembalianDiproses()->exists() || $user->stockOpname()->exists()) {
            throw ValidationException::withMessages([
                'user' => 'Pengguna tidak dapat dihapus karena masih memiliki riwayat transaksi atau audit. Nonaktifkan akun sebagai gantinya.',
            ]);
        }

        $user->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createKategori(array $data): Kategori
    {
        return Kategori::query()->create([
            'kode_kategori' => strtoupper(trim((string) $data['kode_kategori'])),
            'nama_kategori' => trim((string) $data['nama_kategori']),
            'kode_warna' => strtoupper(trim((string) $data['kode_warna'])),
            'last_sequence' => 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateKategori(Kategori $kategori, array $data): Kategori
    {
        $kategori->update([
            'kode_kategori' => strtoupper(trim((string) $data['kode_kategori'])),
            'nama_kategori' => trim((string) $data['nama_kategori']),
            'kode_warna' => strtoupper(trim((string) $data['kode_warna'])),
        ]);

        return $kategori->refresh();
    }

    public function deleteKategori(Kategori $kategori): void
    {
        if ($kategori->barang()->exists()) {
            throw ValidationException::withMessages([
                'kategori' => 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.',
            ]);
        }

        $kategori->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBarang(array $data, ?UploadedFile $foto = null): Barang
    {
        $isUnitTracked = in_array($data['tipe_pelabelan'], ['unit', 'bendera'], true);
        $storedPhotoPath = null;

        if ($foto !== null) {
            $path = $foto->store('barang', 'public');
            $storedPhotoPath = is_string($path) ? $path : null;
        }

        try {
            return Barang::query()->create([
                'id_kategori' => (int) $data['id_kategori'],
                'nama_barang' => trim((string) $data['nama_barang']),
                'barcode_pabrik' => $this->nullIfBlank($data['barcode_pabrik'] ?? null),
                'merk_model' => $this->nullIfBlank($data['merk_model'] ?? null),
                'tipe_pelabelan' => $data['tipe_pelabelan'],
                'tarif_sewa_harian' => $data['tarif_sewa_harian'],
                'denda_per_hari' => $data['denda_per_hari'],
                'stok_total' => $isUnitTracked ? 0 : max(0, (int) ($data['stok_total'] ?? 0)),
                'stok_tersedia' => $isUnitTracked ? 0 : max(0, (int) ($data['stok_tersedia'] ?? 0)),
                'deskripsi' => $this->nullIfBlank($data['deskripsi'] ?? null),
                'kelengkapan_standar' => $this->normalizeKelengkapan($data['kelengkapan_standar'] ?? null),
                'foto' => $storedPhotoPath,
            ]);
        } catch (Throwable $e) {
            if ($storedPhotoPath !== null) {
                Storage::disk('public')->delete($storedPhotoPath);
            }

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBarang(Barang $barang, array $data, ?UploadedFile $foto = null, bool $hapusFoto = false): Barang
    {
        $newPhotoPath = null;

        if ($foto !== null) {
            $path = $foto->store('barang', 'public');
            $newPhotoPath = is_string($path) ? $path : null;
        }

        $oldPhotoPath = $barang->foto;

        try {
            $updated = DB::transaction(function () use ($barang, $data, $newPhotoPath, $hapusFoto): Barang {
                /** @var Barang $lockedBarang */
                $lockedBarang = Barang::query()
                    ->where('id_barang', $barang->id_barang)
                    ->lockForUpdate()
                    ->firstOrFail();

                $isUnitTracked = in_array($data['tipe_pelabelan'], ['unit', 'bendera'], true);

                $finalFoto = $lockedBarang->foto;
                if ($newPhotoPath !== null) {
                    $finalFoto = $newPhotoPath;
                } elseif ($hapusFoto) {
                    $finalFoto = null;
                }

                $lockedBarang->update([
                    'id_kategori' => (int) $data['id_kategori'],
                    'nama_barang' => trim((string) $data['nama_barang']),
                    'barcode_pabrik' => $this->nullIfBlank($data['barcode_pabrik'] ?? null),
                    'merk_model' => $this->nullIfBlank($data['merk_model'] ?? null),
                    'tipe_pelabelan' => $data['tipe_pelabelan'],
                    'tarif_sewa_harian' => $data['tarif_sewa_harian'],
                    'denda_per_hari' => $data['denda_per_hari'],
                    'stok_total' => $isUnitTracked ? $lockedBarang->stok_total : max(0, (int) ($data['stok_total'] ?? 0)),
                    'stok_tersedia' => $isUnitTracked ? $lockedBarang->stok_tersedia : max(0, (int) ($data['stok_tersedia'] ?? 0)),
                    'deskripsi' => $this->nullIfBlank($data['deskripsi'] ?? null),
                    'kelengkapan_standar' => array_key_exists('kelengkapan_standar', $data)
                        ? $this->normalizeKelengkapan($data['kelengkapan_standar'])
                        : $lockedBarang->kelengkapan_standar,
                    'foto' => $finalFoto,
                ]);

                if ($isUnitTracked) {
                    $this->unitBarangService->syncBarangStock($lockedBarang);
                }

                return $lockedBarang->refresh();
            });

            if ($oldPhotoPath !== null && ($newPhotoPath !== null || $hapusFoto)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            return $updated;
        } catch (Throwable $e) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $e;
        }
    }

    public function deleteBarang(Barang $barang): void
    {
        if ($barang->penyewaan()->exists()) {
            throw ValidationException::withMessages([
                'barang' => 'Barang tidak dapat dihapus karena sudah tercatat dalam riwayat penyewaan.',
            ]);
        }

        if ($barang->unitBarang()->where('status_unit', 'dipinjam')->exists()) {
            throw ValidationException::withMessages([
                'barang' => 'Barang tidak dapat dihapus karena masih memiliki unit yang sedang dipinjam.',
            ]);
        }

        $oldPhotoPath = $barang->foto;

        $barang->delete();

        if ($oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }
    }

    private function nullIfBlank(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return list<string>|null
     */
    private function normalizeKelengkapan(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $cleaned = [];
        foreach ($raw as $item) {
            if (! is_string($item)) {
                continue;
            }
            $trimmed = trim($item);
            if ($trimmed !== '' && ! in_array($trimmed, $cleaned, true)) {
                $cleaned[] = $trimmed;
            }
        }

        return $cleaned !== [] ? $cleaned : null;
    }
}
