<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBarangRequest;
use App\Http\Requests\UpdateBarangRequest;
use App\Models\Barang;
use App\Models\Kategori;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BarangController extends Controller
{
    public function __construct(
        private readonly MasterDataService $masterDataService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Barang::class);

        $search = trim((string) $request->string('search'));
        $idKategori = trim((string) $request->string('id_kategori'));
        $tipePelabelan = trim((string) $request->string('tipe_pelabelan'));

        $barangs = Barang::query()
            ->with('kategori:id_kategori,kode_kategori,nama_kategori,kode_warna')
            ->withCount('unitBarang')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('merk_model', 'like', "%{$search}%")
                        ->orWhere('barcode_pabrik', 'like', "%{$search}%");
                });
            })
            ->when($idKategori !== '', fn ($q) => $q->where('id_kategori', (int) $idKategori))
            ->when(in_array($tipePelabelan, ['unit', 'boks', 'bendera'], true), fn ($q) => $q->where('tipe_pelabelan', $tipePelabelan))
            ->orderBy('nama_barang')
            ->paginate(10)
            ->withQueryString();

        $kategoris = Kategori::query()
            ->orderBy('kode_kategori')
            ->get(['id_kategori', 'kode_kategori', 'nama_kategori', 'kode_warna']);

        return Inertia::render('Admin/Barang/Index', [
            'barangs' => $barangs,
            'kategoris' => $kategoris,
            'filters' => [
                'search' => $search,
                'id_kategori' => $idKategori,
                'tipe_pelabelan' => $tipePelabelan,
            ],
        ]);
    }

    public function store(StoreBarangRequest $request): RedirectResponse
    {
        Gate::authorize('create', Barang::class);

        $barang = $this->masterDataService->createBarang(
            $request->validated(),
            $request->file('foto'),
        );

        return redirect()
            ->route('admin.barang.index')
            ->with('success', "Barang {$barang->nama_barang} berhasil ditambahkan ke katalog.");
    }

    public function update(UpdateBarangRequest $request, Barang $barang): RedirectResponse
    {
        Gate::authorize('update', $barang);

        $updated = $this->masterDataService->updateBarang(
            $barang,
            $request->validated(),
            $request->file('foto'),
            $request->boolean('hapus_foto'),
        );

        return redirect()
            ->route('admin.barang.index')
            ->with('success', "Barang {$updated->nama_barang} berhasil diperbarui.");
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        Gate::authorize('delete', $barang);

        try {
            $nama = $barang->nama_barang;
            $this->masterDataService->deleteBarang($barang);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.barang.index')
                ->with('error', (string) collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('admin.barang.index')
            ->with('success', "Barang {$nama} berhasil dihapus.");
    }
}
