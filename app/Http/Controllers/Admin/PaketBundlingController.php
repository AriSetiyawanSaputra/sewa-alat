<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaketBundlingRequest;
use App\Http\Requests\UpdatePaketBundlingRequest;
use App\Models\Barang;
use App\Models\PaketBundling;
use App\Services\PaketBundlingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaketBundlingController extends Controller
{
    public function __construct(
        private readonly PaketBundlingService $paketBundlingService,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $pakets = PaketBundling::query()
            ->with([
                'items.barang:id_barang,id_kategori,nama_barang,merk_model,tarif_sewa_harian,stok_tersedia,foto',
                'items.barang.kategori:id_kategori,kode_kategori,kode_warna',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama_paket', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('nama_paket')
            ->paginate(10)
            ->withQueryString();

        $barangs = Barang::query()
            ->with('kategori:id_kategori,kode_kategori,kode_warna')
            ->orderBy('nama_barang')
            ->get(['id_barang', 'id_kategori', 'nama_barang', 'merk_model', 'tarif_sewa_harian', 'stok_tersedia']);

        return Inertia::render('Admin/PaketBundling/Index', [
            'pakets' => $pakets,
            'barangs' => $barangs,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(StorePaketBundlingRequest $request): RedirectResponse
    {
        $paket = $this->paketBundlingService->create($request->validated());

        return redirect()
            ->route('admin.paket-bundling.index')
            ->with('success', "Paket bundling \"{$paket->nama_paket}\" berhasil ditambahkan.");
    }

    public function update(UpdatePaketBundlingRequest $request, PaketBundling $paketBundling): RedirectResponse
    {
        $updated = $this->paketBundlingService->update($paketBundling, $request->validated());

        return redirect()
            ->route('admin.paket-bundling.index')
            ->with('success', "Paket bundling \"{$updated->nama_paket}\" berhasil diperbarui.");
    }

    public function destroy(PaketBundling $paketBundling): RedirectResponse
    {
        $nama = $paketBundling->nama_paket;
        $this->paketBundlingService->delete($paketBundling);

        return redirect()
            ->route('admin.paket-bundling.index')
            ->with('success', "Paket bundling \"{$nama}\" berhasil dihapus.");
    }
}
