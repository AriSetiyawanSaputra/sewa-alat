<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\UnitBarang;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UnitBarangService
{
    public function __construct(
        private readonly AssetCodeGeneratorService $assetCodeGenerator,
    ) {}

    /**
     * Register a new physical unit with auto-generated asset code, optional photo upload,
     * and automatic stock synchronization.
     *
     * @param  array<string, mixed>  $data
     */
    public function createUnit(array $data, ?UploadedFile $fotoAwal = null): UnitBarang
    {
        $storedPhotoPath = null;

        if ($fotoAwal !== null) {
            $path = $fotoAwal->store('unit-barang', 'public');
            $storedPhotoPath = is_string($path) ? $path : null;
        }

        try {
            return DB::transaction(function () use ($data, $storedPhotoPath): UnitBarang {
                /** @var Barang $barang */
                $barang = Barang::query()
                    ->where('id_barang', (int) $data['id_barang'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $kodeAset = $this->assetCodeGenerator->generateNextCode($barang->id_kategori);

                $unit = UnitBarang::query()->create([
                    'id_barang' => $barang->id_barang,
                    'kode_aset' => $kodeAset,
                    'nomor_seri' => $this->nullIfBlank($data['nomor_seri'] ?? null),
                    'lokasi_gudang' => trim((string) $data['lokasi_gudang']),
                    'kode_rak' => $this->nullIfBlank($data['kode_rak'] ?? null),
                    'status_unit' => $data['status_unit'] ?? 'tersedia',
                    'kondisi_fisik' => $data['kondisi_fisik'] ?? 'baik',
                    'foto_awal' => $storedPhotoPath,
                ]);

                $this->syncBarangStock($barang);

                return $unit;
            });
        } catch (Throwable $e) {
            if ($storedPhotoPath !== null) {
                Storage::disk('public')->delete($storedPhotoPath);
            }

            throw $e;
        }
    }

    /**
     * Update an existing physical unit and synchronize its parent barang stock.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateUnit(UnitBarang $unit, array $data, ?UploadedFile $fotoAwal = null): UnitBarang
    {
        $newPhotoPath = null;

        if ($fotoAwal !== null) {
            $path = $fotoAwal->store('unit-barang', 'public');
            $newPhotoPath = is_string($path) ? $path : null;
        }

        $oldPhotoPath = $unit->foto_awal;

        try {
            $updated = DB::transaction(function () use ($unit, $data, $newPhotoPath): UnitBarang {
                /** @var UnitBarang $lockedUnit */
                $lockedUnit = UnitBarang::query()
                    ->where('id_unit', $unit->id_unit)
                    ->lockForUpdate()
                    ->firstOrFail();

                /** @var Barang $barang */
                $barang = Barang::query()
                    ->where('id_barang', $lockedUnit->id_barang)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedUnit->update([
                    'nomor_seri' => $this->nullIfBlank($data['nomor_seri'] ?? null),
                    'lokasi_gudang' => trim((string) $data['lokasi_gudang']),
                    'kode_rak' => $this->nullIfBlank($data['kode_rak'] ?? null),
                    'status_unit' => $data['status_unit'],
                    'kondisi_fisik' => $data['kondisi_fisik'],
                    'foto_awal' => $newPhotoPath ?? $lockedUnit->foto_awal,
                ]);

                $this->syncBarangStock($barang);

                return $lockedUnit->refresh();
            });

            if ($newPhotoPath !== null && $oldPhotoPath !== null) {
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

    /**
     * Soft-delete a physical unit (without resetting category sequence) and synchronize stock.
     */
    public function deleteUnit(UnitBarang $unit): void
    {
        DB::transaction(function () use ($unit): void {
            /** @var UnitBarang $lockedUnit */
            $lockedUnit = UnitBarang::query()
                ->where('id_unit', $unit->id_unit)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUnit->status_unit === 'dipinjam') {
                throw ValidationException::withMessages([
                    'unit' => 'Unit yang sedang berstatus dipinjam tidak dapat dihapus sebelum dikembalikan.',
                ]);
            }

            /** @var Barang $barang */
            $barang = Barang::query()
                ->where('id_barang', $lockedUnit->id_barang)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedUnit->delete();

            $this->syncBarangStock($barang);
        });
    }

    /**
     * Synchronize barang.stok_total and barang.stok_tersedia from actual unit_barang counts
     * for items with tipe_pelabelan 'unit' or 'bendera'.
     */
    public function syncBarangStock(Barang $barang): void
    {
        if (! in_array($barang->tipe_pelabelan, ['unit', 'bendera'], true)) {
            return;
        }

        $stokTotal = UnitBarang::query()
            ->where('id_barang', $barang->id_barang)
            ->count();

        $stokTersedia = UnitBarang::query()
            ->where('id_barang', $barang->id_barang)
            ->where('status_unit', 'tersedia')
            ->count();

        $barang->update([
            'stok_total' => max(0, $stokTotal),
            'stok_tersedia' => max(0, $stokTersedia),
        ]);
    }

    private function nullIfBlank(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
