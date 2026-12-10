<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\UnitBarang;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicCatalogController extends Controller
{
    /**
     * Display the public SewaAlat homepage and interactive equipment catalog.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $kategoriId = trim((string) $request->string('kategori_id'));

        $kategoris = Kategori::query()
            ->withCount('barang')
            ->orderBy('kode_kategori')
            ->get(['id_kategori', 'kode_kategori', 'nama_kategori', 'kode_warna']);

        $barangs = Barang::query()
            ->with('kategori:id_kategori,kode_kategori,nama_kategori,kode_warna')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('merk_model', 'like', "%{$search}%")
                        ->orWhere('barcode_pabrik', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhereHas('kategori', function ($katQuery) use ($search): void {
                            $katQuery
                                ->where('kode_kategori', 'like', "%{$search}%")
                                ->orWhere('nama_kategori', 'like', "%{$search}%");
                        });
                });
            })
            ->when($kategoriId !== '' && ctype_digit($kategoriId), fn ($q) => $q->where('id_kategori', (int) $kategoriId))
            ->orderByDesc('stok_tersedia')
            ->orderBy('nama_barang')
            ->paginate(9)
            ->withQueryString();

        $paketBundlings = PaketBundling::query()
            ->with([
                'items.barang:id_barang,id_kategori,nama_barang,tarif_sewa_harian,stok_tersedia,foto',
                'items.barang.kategori:id_kategori,kode_kategori,kode_warna',
            ])
            ->where('is_active', true)
            ->orderBy('nama_paket')
            ->get();

        return Inertia::render('Welcome', [
            'kategoris' => $kategoris,
            'barangs' => $barangs,
            'paketBundlings' => $paketBundlings,
            'stats' => [
                'totalJenisAlat' => Barang::query()->count(),
                'totalUnitTersedia' => UnitBarang::query()->where('status_unit', 'tersedia')->count(),
                'totalKategori' => $kategoris->count(),
            ],
            'filters' => [
                'search' => $search,
                'kategori_id' => $kategoriId,
            ],
        ]);
    }
}
