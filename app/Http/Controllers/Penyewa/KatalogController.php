<?php

namespace App\Http\Controllers\Penyewa;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KatalogController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $search = trim((string) $request->string('search'));
        $idKategori = trim((string) $request->string('id_kategori'));
        $onlyAvailable = $request->boolean('only_available', true);

        $barangs = Barang::query()
            ->with('kategori:id_kategori,kode_kategori,nama_kategori,kode_warna')
            ->when($onlyAvailable, fn ($q) => $q->where('stok_tersedia', '>', 0))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('merk_model', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->when($idKategori !== '', fn ($q) => $q->where('id_kategori', (int) $idKategori))
            ->orderByDesc('stok_tersedia')
            ->orderBy('nama_barang')
            ->paginate(12)
            ->withQueryString();

        $kategoris = Kategori::query()
            ->orderBy('kode_kategori')
            ->get(['id_kategori', 'kode_kategori', 'nama_kategori', 'kode_warna']);

        $activeRentals = Penyewaan::query()
            ->where('id_penyewa', $user->id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->count();

        $paketBundlings = PaketBundling::query()
            ->with([
                'items.barang:id_barang,id_kategori,nama_barang,merk_model,tarif_sewa_harian,denda_per_hari,stok_tersedia,foto',
                'items.barang.kategori:id_kategori,kode_kategori,kode_warna',
            ])
            ->where('is_active', true)
            ->orderBy('nama_paket')
            ->get();

        return Inertia::render('Penyewa/Katalog/Index', [
            'barangs' => $barangs,
            'kategoris' => $kategoris,
            'paketBundlings' => $paketBundlings,
            'today' => now()->toDateString(),
            'quota' => [
                'active' => $activeRentals,
                'max' => $this->settingService->maxActiveRentals(),
            ],
            'filters' => [
                'search' => $search,
                'id_kategori' => $idKategori,
                'only_available' => $onlyAvailable,
            ],
        ]);
    }
}
