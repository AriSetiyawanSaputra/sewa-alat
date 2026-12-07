<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKategoriRequest;
use App\Http\Requests\UpdateKategoriRequest;
use App\Models\Kategori;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KategoriController extends Controller
{
    public function __construct(
        private readonly MasterDataService $masterDataService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Kategori::class);

        $search = trim((string) $request->string('search'));

        $kategoris = Kategori::query()
            ->withCount('barang')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('kode_kategori', 'like', "%{$search}%")
                        ->orWhere('nama_kategori', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode_kategori')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Kategori/Index', [
            'kategoris' => $kategoris,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(StoreKategoriRequest $request): RedirectResponse
    {
        Gate::authorize('create', Kategori::class);

        $kategori = $this->masterDataService->createKategori($request->validated());

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', "Kategori {$kategori->kode_kategori} ({$kategori->nama_kategori}) berhasil ditambahkan.");
    }

    public function update(UpdateKategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        Gate::authorize('update', $kategori);

        $updated = $this->masterDataService->updateKategori($kategori, $request->validated());

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', "Kategori {$updated->kode_kategori} berhasil diperbarui.");
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        Gate::authorize('delete', $kategori);

        try {
            $kode = $kategori->kode_kategori;
            $this->masterDataService->deleteKategori($kategori);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.kategori.index')
                ->with('error', (string) collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', "Kategori {$kode} berhasil dihapus.");
    }
}
