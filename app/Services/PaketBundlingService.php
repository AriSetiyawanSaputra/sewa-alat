<?php

namespace App\Services;

use App\Models\PaketBundling;
use App\Models\PaketBundlingItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaketBundlingService
{
    /**
     * Create a new Paket Bundling with its component items.
     *
     * @param  array{
     *     nama_paket: string,
     *     deskripsi?: string|null,
     *     harga_paket_per_hari: int|float|string,
     *     is_active?: bool,
     *     items: array<int, array{barang_id: int|string, jumlah: int|string}>,
     * }  $data
     */
    public function create(array $data): PaketBundling
    {
        return DB::transaction(function () use ($data): PaketBundling {
            $paket = PaketBundling::query()->create([
                'nama_paket' => trim($data['nama_paket']),
                'slug' => $this->generateUniqueSlug($data['nama_paket']),
                'deskripsi' => isset($data['deskripsi']) && trim((string) $data['deskripsi']) !== ''
                    ? trim((string) $data['deskripsi'])
                    : null,
                'harga_paket_per_hari' => round((float) $data['harga_paket_per_hari'], 2),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->syncItems($paket, $data['items']);

            return $paket->load('items.barang.kategori');
        });
    }

    /**
     * Update an existing Paket Bundling and replace its component items.
     *
     * @param  array{
     *     nama_paket: string,
     *     deskripsi?: string|null,
     *     harga_paket_per_hari: int|float|string,
     *     is_active?: bool,
     *     items: array<int, array{barang_id: int|string, jumlah: int|string}>,
     * }  $data
     */
    public function update(PaketBundling $paket, array $data): PaketBundling
    {
        return DB::transaction(function () use ($paket, $data): PaketBundling {
            $nama = trim($data['nama_paket']);
            $slug = $paket->nama_paket !== $nama
                ? $this->generateUniqueSlug($nama, $paket->id_paket)
                : $paket->slug;

            $paket->update([
                'nama_paket' => $nama,
                'slug' => $slug,
                'deskripsi' => isset($data['deskripsi']) && trim((string) $data['deskripsi']) !== ''
                    ? trim((string) $data['deskripsi'])
                    : null,
                'harga_paket_per_hari' => round((float) $data['harga_paket_per_hari'], 2),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->syncItems($paket, $data['items']);

            return $paket->refresh()->load('items.barang.kategori');
        });
    }

    public function delete(PaketBundling $paket): void
    {
        DB::transaction(function () use ($paket): void {
            $paket->items()->delete();
            $paket->delete();
        });
    }

    /**
     * @param  array<int, array{barang_id: int|string, jumlah: int|string}>  $items
     */
    private function syncItems(PaketBundling $paket, array $items): void
    {
        $merged = [];
        foreach ($items as $item) {
            $barangId = (int) $item['barang_id'];
            $qty = max(1, (int) $item['jumlah']);
            $merged[$barangId] = ($merged[$barangId] ?? 0) + $qty;
        }

        $paket->items()->delete();

        foreach ($merged as $barangId => $qty) {
            PaketBundlingItem::query()->create([
                'paket_bundling_id' => $paket->id_paket,
                'barang_id' => $barangId,
                'jumlah' => $qty,
            ]);
        }
    }

    private function generateUniqueSlug(string $namaPaket, ?int $ignoreId = null): string
    {
        $base = Str::slug($namaPaket) ?: 'paket-bundling';
        $slug = $base;
        $counter = 2;

        while (
            PaketBundling::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id_paket', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
