<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnitBarangRequest;
use App\Http\Requests\UpdateUnitBarangRequest;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use App\Services\UnitBarangService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UnitBarangController extends Controller
{
    public function __construct(
        private readonly UnitBarangService $unitBarangService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', UnitBarang::class);

        $search = trim((string) $request->string('search'));
        $idKategori = trim((string) $request->string('id_kategori'));
        $lokasiGudang = trim((string) $request->string('lokasi_gudang'));
        $kodeRak = trim((string) $request->string('kode_rak'));
        $statusUnit = trim((string) $request->string('status_unit'));

        $units = UnitBarang::query()
            ->with(['barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan,foto', 'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('kode_aset', 'like', "%{$search}%")
                        ->orWhere('nomor_seri', 'like', "%{$search}%")
                        ->orWhere('kode_rak', 'like', "%{$search}%")
                        ->orWhereHas('barang', fn ($barangQuery) => $barangQuery->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($idKategori !== '', fn ($q) => $q->whereHas('barang', fn ($bq) => $bq->where('id_kategori', (int) $idKategori)))
            ->when($lokasiGudang !== '', fn ($q) => $q->where('lokasi_gudang', $lokasiGudang))
            ->when($kodeRak !== '', fn ($q) => $q->where('kode_rak', 'like', "%{$kodeRak}%"))
            ->when(in_array($statusUnit, ['tersedia', 'dipinjam', 'rusak', 'hilang'], true), fn ($q) => $q->where('status_unit', $statusUnit))
            ->orderByDesc('id_unit')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (UnitBarang $unit): array => [
                'id_unit' => $unit->id_unit,
                'id_barang' => $unit->id_barang,
                'kode_aset' => $unit->kode_aset,
                'nomor_seri' => $unit->nomor_seri,
                'lokasi_gudang' => $unit->lokasi_gudang,
                'kode_rak' => $unit->kode_rak,
                'status_unit' => $unit->status_unit,
                'kondisi_fisik' => $unit->kondisi_fisik,
                'foto_awal' => $unit->foto_awal,
                'foto_awal_url' => $unit->foto_awal !== null ? Storage::disk('public')->url($unit->foto_awal) : null,
                'barang' => $unit->barang !== null ? [
                    'id_barang' => $unit->barang->id_barang,
                    'nama_barang' => $unit->barang->nama_barang,
                    'merk_model' => $unit->barang->merk_model,
                    'tipe_pelabelan' => $unit->barang->tipe_pelabelan,
                    'foto_url' => $unit->barang->foto_url,
                    'kategori' => $unit->barang->kategori !== null ? [
                        'id_kategori' => $unit->barang->kategori->id_kategori,
                        'kode_kategori' => $unit->barang->kategori->kode_kategori,
                        'nama_kategori' => $unit->barang->kategori->nama_kategori,
                        'kode_warna' => $unit->barang->kategori->kode_warna,
                    ] : null,
                ] : null,
                'created_at' => $unit->created_at?->toISOString(),
            ]);

        $barangs = Barang::query()
            ->with('kategori:id_kategori,kode_kategori,kode_warna')
            ->whereIn('tipe_pelabelan', ['unit', 'bendera'])
            ->orderBy('nama_barang')
            ->get(['id_barang', 'id_kategori', 'nama_barang', 'merk_model', 'tipe_pelabelan', 'foto']);

        $kategoris = Kategori::query()
            ->orderBy('kode_kategori')
            ->get(['id_kategori', 'kode_kategori', 'nama_kategori', 'kode_warna']);

        $lokasiOptions = UnitBarang::query()
            ->select('lokasi_gudang')
            ->distinct()
            ->orderBy('lokasi_gudang')
            ->pluck('lokasi_gudang');

        return Inertia::render('Admin/UnitBarang/Index', [
            'units' => $units,
            'barangs' => $barangs,
            'kategoris' => $kategoris,
            'lokasiOptions' => $lokasiOptions,
            'filters' => [
                'search' => $search,
                'id_kategori' => $idKategori,
                'lokasi_gudang' => $lokasiGudang,
                'kode_rak' => $kodeRak,
                'status_unit' => $statusUnit,
            ],
        ]);
    }

    public function store(StoreUnitBarangRequest $request): RedirectResponse
    {
        Gate::authorize('create', UnitBarang::class);

        $unit = $this->unitBarangService->createUnit(
            $request->validated(),
            $request->file('foto_awal'),
        );

        return redirect()
            ->route('admin.unit-barang.index')
            ->with('success', "Unit fisik {$unit->kode_aset} berhasil didaftarkan dan stok telah disinkronkan.");
    }

    public function update(UpdateUnitBarangRequest $request, UnitBarang $unitBarang): RedirectResponse
    {
        Gate::authorize('update', $unitBarang);

        $updated = $this->unitBarangService->updateUnit(
            $unitBarang,
            $request->validated(),
            $request->file('foto_awal'),
        );

        return redirect()
            ->route('admin.unit-barang.index')
            ->with('success', "Unit fisik {$updated->kode_aset} berhasil diperbarui.");
    }

    public function destroy(UnitBarang $unitBarang): RedirectResponse
    {
        Gate::authorize('delete', $unitBarang);

        try {
            $kodeAset = $unitBarang->kode_aset;
            $this->unitBarangService->deleteUnit($unitBarang);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.unit-barang.index')
                ->with('error', (string) collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('admin.unit-barang.index')
            ->with('success', "Unit fisik {$kodeAset} berhasil dihapus (arsip soft-delete) dan stok telah disinkronkan.");
    }
}
