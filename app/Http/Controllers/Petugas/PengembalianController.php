<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengembalianRequest;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\User;
use App\Services\PengembalianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PengembalianController extends Controller
{
    public function __construct(
        private readonly PengembalianService $pengembalianService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Penyewaan::class);

        $search = trim((string) $request->string('search'));

        $activeRentals = Penyewaan::query()
            ->with([
                'penyewa:id,name,no_hp',
                'barang:id_barang,id_kategori,nama_barang,denda_per_hari,tipe_pelabelan',
                'barang.kategori:id_kategori,kode_kategori,kode_warna',
                'units.unit:id_unit,kode_aset,lokasi_gudang,kode_rak',
            ])
            ->where('status', 'disetujui')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhereHas('penyewa', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"))
                        ->orWhereHas('units.unit', fn ($unq) => $unq->where('kode_aset', 'like', "%{$search}%"));
                });
            })
            ->orderBy('tgl_kembali_rencana')
            ->get();

        $recentReturns = Pengembalian::query()
            ->with([
                'penyewaan:id_penyewaan,kode_transaksi,id_penyewa,id_barang,jumlah_sewa,tgl_kembali_rencana,total_biaya_sewa,status_pembayaran',
                'penyewaan.penyewa:id,name',
                'penyewaan.barang:id_barang,nama_barang',
                'petugas:id,name',
            ])
            ->orderByDesc('id_pengembalian')
            ->limit(15)
            ->get();

        return Inertia::render('Petugas/Pengembalian/Index', [
            'activeRentals' => $activeRentals,
            'recentReturns' => $recentReturns,
            'today' => now()->toDateString(),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function show(Penyewaan $penyewaan): Response
    {
        Gate::authorize('processReturn', $penyewaan);

        $penyewaan->load([
            'penyewa:id,name,email,no_hp,nik_identitas',
            'barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan,tarif_sewa_harian,denda_per_hari',
            'barang.kategori:id_kategori,kode_kategori,kode_warna',
            'items.barang:id_barang,nama_barang,denda_per_hari,tipe_pelabelan',
            'units.unit:id_unit,id_barang,kode_aset,nomor_seri,lokasi_gudang,kode_rak,kondisi_fisik',
        ]);

        return Inertia::render('Petugas/Pengembalian/Process', [
            'penyewaan' => $penyewaan,
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StorePengembalianRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('processReturn', $penyewaan);

        /** @var User $petugas */
        $petugas = $request->user();

        $pengembalian = $this->pengembalianService->processReturn(
            $penyewaan,
            $petugas,
            $request->validated(),
        );

        $dendaText = (float) $pengembalian->total_denda > 0
            ? ' Denda keterlambatan: Rp '.number_format((float) $pengembalian->total_denda, 0, ',', '.').'.'
            : ' Tepat waktu (tanpa denda).';

        return redirect()
            ->route('petugas.pengembalian.index')
            ->with('success', "Pengembalian {$penyewaan->kode_transaksi} berhasil diselesaikan.{$dendaText}")
            ->with('receipt_penyewaan', [
                'id_penyewaan' => $penyewaan->id_penyewaan,
                'kode_transaksi' => $penyewaan->kode_transaksi,
                'type' => 'pengembalian',
            ]);
    }

    public function markFinePaid(Pengembalian $pengembalian): RedirectResponse
    {
        $updated = $this->pengembalianService->markFinePaid($pengembalian);

        return redirect()
            ->back()
            ->with('success', "Denda pengembalian #{$updated->id_pengembalian} berhasil ditandai Lunas.");
    }
}
