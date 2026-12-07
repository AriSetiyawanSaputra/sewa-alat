<?php

namespace App\Http\Controllers\Penyewa;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePenyewaanRequest;
use App\Models\Barang;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\PenyewaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PenyewaanController extends Controller
{
    public function __construct(
        private readonly PenyewaanService $penyewaanService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Penyewaan::class);

        /** @var User $user */
        $user = $request->user();
        $statusFilter = trim((string) $request->string('status'));

        $penyewaans = Penyewaan::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang,merk_model,tarif_sewa_harian,denda_per_hari',
                'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
                'petugas:id,name',
                'units.unit:id_unit,kode_aset,lokasi_gudang,kode_rak',
                'pengembalian:id_pengembalian,id_penyewaan,tgl_kembali,hari_terlambat,total_denda,status_denda,catatan_pengembalian',
            ])
            ->where('id_penyewa', $user->id)
            ->when(in_array($statusFilter, ['menunggu', 'disetujui', 'dikembalikan', 'ditolak'], true), fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('id_penyewaan')
            ->paginate(10)
            ->withQueryString();

        $activeRentals = Penyewaan::query()
            ->where('id_penyewa', $user->id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->count();

        return Inertia::render('Penyewa/Penyewaan/Index', [
            'penyewaans' => $penyewaans,
            'quota' => [
                'active' => $activeRentals,
                'max' => PenyewaanService::MAX_ACTIVE_RENTALS,
            ],
            'filters' => [
                'status' => $statusFilter,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Penyewaan::class);

        /** @var User $user */
        $user = $request->user();

        $barangs = Barang::query()
            ->with('kategori:id_kategori,kode_kategori,nama_kategori,kode_warna')
            ->where('stok_tersedia', '>', 0)
            ->orderBy('nama_barang')
            ->get([
                'id_barang',
                'id_kategori',
                'nama_barang',
                'merk_model',
                'tipe_pelabelan',
                'tarif_sewa_harian',
                'denda_per_hari',
                'stok_tersedia',
            ]);

        $activeRentals = Penyewaan::query()
            ->where('id_penyewa', $user->id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->count();

        return Inertia::render('Penyewa/Penyewaan/Create', [
            'barangs' => $barangs,
            'selectedBarangId' => $request->integer('id_barang') ?: null,
            'quota' => [
                'active' => $activeRentals,
                'max' => PenyewaanService::MAX_ACTIVE_RENTALS,
            ],
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StorePenyewaanRequest $request): RedirectResponse
    {
        Gate::authorize('create', Penyewaan::class);

        /** @var User $user */
        $user = $request->user();

        $penyewaan = $this->penyewaanService->create($user, $request->validated());

        return redirect()
            ->route('penyewa.penyewaan.index')
            ->with('success', "Pengajuan sewa {$penyewaan->kode_transaksi} berhasil dikirim dan menunggu verifikasi petugas.");
    }
}
