<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApprovePenyewaanRequest;
use App\Http\Requests\RejectPenyewaanRequest;
use App\Http\Requests\UpdatePaymentStatusRequest;
use App\Models\Penyewaan;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\PenyewaanService;
use App\Services\WhatsappReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AntreanPenyewaanController extends Controller
{
    public function __construct(
        private readonly PenyewaanService $penyewaanService,
        private readonly WhatsappReminderService $whatsappReminderService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Penyewaan::class);

        $tab = trim((string) $request->string('tab', 'menunggu'));
        if (! in_array($tab, ['menunggu', 'disetujui', 'riwayat'], true)) {
            $tab = 'menunggu';
        }

        $search = trim((string) $request->string('search'));

        $penyewaans = Penyewaan::query()
            ->with([
                'penyewa:id,name,email,no_hp,no_whatsapp,nik_identitas,kyc_status,is_blacklisted',
                'barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan,stok_tersedia,denda_per_hari',
                'barang.kategori:id_kategori,kode_kategori,kode_warna',
                'items.barang:id_barang,nama_barang,tipe_pelabelan,denda_per_hari',
                'units.unit:id_unit,kode_aset,lokasi_gudang,kode_rak',
                'pengembalian:id_pengembalian,id_penyewaan,total_denda,denda_kerusakan,status_denda',
            ])
            ->when($tab === 'menunggu', fn ($q) => $q->where('status', 'menunggu'))
            ->when($tab === 'disetujui', fn ($q) => $q->where('status', 'disetujui'))
            ->when($tab === 'riwayat', fn ($q) => $q->whereIn('status', ['dikembalikan', 'ditolak']))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhereHas('penyewa', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('barang', fn ($bq) => $bq->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id_penyewaan')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Penyewaan $item): Penyewaan {
                $item->setAttribute('wa_reminder_url', $this->whatsappReminderService->buildReminderUrl($item));

                return $item;
            });

        return Inertia::render('Petugas/Antrean/Index', [
            'penyewaans' => $penyewaans,
            'counts' => [
                'menunggu' => Penyewaan::query()->where('status', 'menunggu')->count(),
                'disetujui' => Penyewaan::query()->where('status', 'disetujui')->count(),
            ],
            'filters' => [
                'tab' => $tab,
                'search' => $search,
            ],
        ]);
    }

    public function show(Penyewaan $penyewaan): Response
    {
        Gate::authorize('view', $penyewaan);

        $penyewaan->load([
            'penyewa:id,name,email,no_hp,no_whatsapp,nik_identitas,alamat,kyc_status,kyc_catatan,kyc_foto_path,is_blacklisted,blacklist_alasan',
            'petugas:id,name',
            'barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan,tarif_sewa_harian,denda_per_hari,stok_tersedia,kelengkapan_standar',
            'barang.kategori:id_kategori,kode_kategori,nama_kategori,kode_warna',
            'items.barang:id_barang,id_kategori,nama_barang,merk_model,tipe_pelabelan,tarif_sewa_harian,denda_per_hari,stok_tersedia,kelengkapan_standar',
            'items.barang.kategori:id_kategori,kode_kategori,kode_warna',
            'units.unit:id_unit,id_barang,kode_aset,nomor_seri,lokasi_gudang,kode_rak,status_unit,kondisi_fisik',
            'units.inspeksiBefore',
            'units.inspeksiAfter',
            'pengembalian:id_pengembalian,id_penyewaan,tgl_kembali,hari_terlambat,total_denda,denda_kerusakan,keterangan_denda_kerusakan,status_denda,catatan_pengembalian',
        ]);

        if ($penyewaan->penyewa !== null) {
            $penyewaan->penyewa->setAttribute(
                'has_kyc_foto',
                is_string($penyewaan->penyewa->kyc_foto_path) && $penyewaan->penyewa->kyc_foto_path !== '',
            );
            $penyewaan->penyewa->makeHidden(['kyc_foto_path']);
        }

        $penyewaan->setAttribute('wa_reminder_url', $this->whatsappReminderService->buildReminderUrl($penyewaan));

        $barangIds = $penyewaan->items->isNotEmpty()
            ? $penyewaan->items->pluck('barang_id')->unique()->values()->all()
            : [$penyewaan->id_barang];

        $availableUnits = UnitBarang::query()
            ->with('barang:id_barang,nama_barang,kelengkapan_standar')
            ->whereIn('id_barang', $barangIds)
            ->where('status_unit', 'tersedia')
            ->orderBy('id_barang')
            ->orderBy('kode_aset')
            ->get(['id_unit', 'id_barang', 'kode_aset', 'nomor_seri', 'lokasi_gudang', 'kode_rak', 'kondisi_fisik']);

        return Inertia::render('Petugas/Antrean/Show', [
            'penyewaan' => $penyewaan,
            'availableUnits' => $availableUnits,
        ]);
    }

    public function approve(ApprovePenyewaanRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('approve', $penyewaan);

        /** @var User $petugas */
        $petugas = $request->user();

        /** @var array{unit_ids: array<int, int|string>, status_pembayaran: string, jenis_jaminan?: string|null, nominal_deposit?: int|float|string|null, inspeksi?: array<int, array<string, mixed>>} $validated */
        $validated = $request->validated();

        $approved = $this->penyewaanService->approve(
            $penyewaan,
            $petugas,
            $validated['unit_ids'],
            $validated['status_pembayaran'],
            [
                'jenis_jaminan' => $validated['jenis_jaminan'] ?? null,
                'nominal_deposit' => $validated['nominal_deposit'] ?? null,
            ],
            $validated['inspeksi'] ?? [],
        );

        return redirect()
            ->route('petugas.antrean.index', ['tab' => 'disetujui'])
            ->with('success', "Serah terima {$approved->kode_transaksi} berhasil dikonfirmasi.")
            ->with('receipt_penyewaan', [
                'id_penyewaan' => $approved->id_penyewaan,
                'kode_transaksi' => $approved->kode_transaksi,
                'type' => 'serah_terima',
            ]);
    }

    public function reject(RejectPenyewaanRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('reject', $penyewaan);

        /** @var User $petugas */
        $petugas = $request->user();

        $rejected = $this->penyewaanService->reject(
            $penyewaan,
            $petugas,
            (string) $request->validated('catatan_penolakan'),
        );

        return redirect()
            ->route('petugas.antrean.index')
            ->with('success', "Pengajuan {$rejected->kode_transaksi} telah ditolak.");
    }

    public function updatePayment(UpdatePaymentStatusRequest $request, Penyewaan $penyewaan): RedirectResponse
    {
        Gate::authorize('updatePayment', $penyewaan);

        $updated = $this->penyewaanService->updatePaymentStatus(
            $penyewaan,
            (string) $request->validated('status_pembayaran'),
        );

        $label = $updated->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Bayar';

        return redirect()
            ->back()
            ->with('success', "Status pembayaran {$updated->kode_transaksi} diperbarui menjadi {$label}.");
    }
}
