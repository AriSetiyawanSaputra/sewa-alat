<?php

namespace App\Services;

use App\Models\Kategori;
use Illuminate\Support\Facades\DB;

class AssetCodeGeneratorService
{
    /**
     * Generate a unique monotonic asset code in [KODE_KATEGORI]-[4 DIGIT] format.
     *
     * Uses pessimistic locking on the kategori row to prevent duplicate codes
     * under concurrent requests and never reuses deleted or lost unit sequences.
     */
    public function generateNextCode(int $idKategori): string
    {
        return DB::transaction(function () use ($idKategori): string {
            /** @var Kategori $kategori */
            $kategori = Kategori::query()
                ->where('id_kategori', $idKategori)
                ->lockForUpdate()
                ->firstOrFail();

            $kategori->last_sequence += 1;
            $kategori->save();

            return sprintf('%s-%04d', strtoupper($kategori->kode_kategori), $kategori->last_sequence);
        });
    }
}
