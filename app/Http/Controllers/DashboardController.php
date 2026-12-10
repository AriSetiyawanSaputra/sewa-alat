<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\StockOpname;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\SettingService;
use App\Services\WhatsappReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly WhatsappReminderService $whatsappReminderService,
    ) {}

    /**
     * Display a dynamic dashboard based on the authenticated user's role.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return match ($user->role) {
            'admin' => $this->adminDashboard(),
            'petugas' => $this->petugasDashboard(),
            default => $this->penyewaDashboard($user),
        };
    }

    private function adminDashboard(): Response
    {
        $unitCounts = UnitBarang::query()
            ->select('status_unit', DB::raw('COUNT(*) as total'))
            ->groupBy('status_unit')
            ->pluck('total', 'status_unit');

        $kategoriSummary = Kategori::query()
            ->withCount('barang')
            ->orderBy('kode_kategori')
            ->get(['id_kategori', 'kode_kategori', 'nama_kategori', 'kode_warna', 'last_sequence']);

        $activeRentals = Penyewaan::query()
            ->with([
                'penyewa:id,name,no_hp,no_whatsapp,kyc_status',
                'barang:id_barang,nama_barang,denda_per_hari',
                'items.barang:id_barang,nama_barang,denda_per_hari',
            ])
            ->where('status', 'disetujui')
            ->orderBy('tgl_kembali_rencana')
            ->limit(6)
            ->get()
            ->map(function (Penyewaan $item): array {
                return [
                    'id_penyewaan' => $item->id_penyewaan,
                    'kode_transaksi' => $item->kode_transaksi,
                    'penyewa_name' => $item->penyewa?->name ?? '-',
                    'nama_barang' => $item->items->isNotEmpty()
                        ? $item->items->map(fn ($i) => ($i->barang?->nama_barang ?? 'Alat')." ({$i->jumlah}x)")->implode(', ')
                        : ($item->barang?->nama_barang ?? '-'),
                    'tgl_kembali_rencana' => $item->tgl_kembali_rencana->toDateString(),
                    'is_overdue' => $item->tgl_kembali_rencana->isBefore(now()->startOfDay()),
                    'status_pembayaran' => $item->status_pembayaran,
                    'total_biaya_sewa' => (float) $item->total_biaya_sewa,
                    'wa_reminder_url' => $this->whatsappReminderService->buildReminderUrl($item),
                ];
            });

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'totalUsers' => User::query()->count(),
                'totalKategori' => $kategoriSummary->count(),
                'totalBarang' => Barang::query()->count(),
                'totalUnit' => (int) $unitCounts->sum(),
                'unitTersedia' => (int) ($unitCounts['tersedia'] ?? 0),
                'unitDipinjam' => (int) ($unitCounts['dipinjam'] ?? 0),
                'unitRusak' => (int) ($unitCounts['rusak'] ?? 0),
                'unitHilang' => (int) ($unitCounts['hilang'] ?? 0),
                'penyewaanMenunggu' => Penyewaan::query()->where('status', 'menunggu')->count(),
                'penyewaanAktif' => Penyewaan::query()->whereIn('status', ['menunggu', 'disetujui'])->count(),
                'pendapatanLunas' => (float) Penyewaan::query()->where('status_pembayaran', 'lunas')->sum('total_biaya_sewa'),
                'dendaBelumLunas' => (float) Pengembalian::query()->where('status_denda', 'belum_lunas')->sum(DB::raw('total_denda + denda_kerusakan')),
                'kycMenunggu' => User::query()->where('kyc_status', 'menunggu_verifikasi')->count(),
            ],
            'kategoriSummary' => $kategoriSummary,
            'activeRentals' => $activeRentals,
        ]);
    }

    private function petugasDashboard(): Response
    {
        $unitCounts = UnitBarang::query()
            ->select('status_unit', DB::raw('COUNT(*) as total'))
            ->groupBy('status_unit')
            ->pluck('total', 'status_unit');

        $lokasiGudang = UnitBarang::query()
            ->select('lokasi_gudang', DB::raw('COUNT(*) as total_unit'))
            ->groupBy('lokasi_gudang')
            ->orderBy('lokasi_gudang')
            ->get();

        return Inertia::render('Petugas/Dashboard', [
            'stats' => [
                'antreanMenunggu' => Penyewaan::query()->where('status', 'menunggu')->count(),
                'sedangDisewa' => Penyewaan::query()->where('status', 'disetujui')->count(),
                'unitTersedia' => (int) ($unitCounts['tersedia'] ?? 0),
                'unitDipinjam' => (int) ($unitCounts['dipinjam'] ?? 0),
                'unitRusak' => (int) ($unitCounts['rusak'] ?? 0),
                'opnameBerjalan' => StockOpname::query()->where('status', 'berjalan')->count(),
            ],
            'lokasiGudang' => $lokasiGudang,
        ]);
    }

    private function penyewaDashboard(User $user): Response
    {
        $transaksiAktif = Penyewaan::query()
            ->where('id_penyewa', $user->id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->count();

        $totalRiwayat = Penyewaan::query()
            ->where('id_penyewa', $user->id)
            ->count();

        $tagihanSewaBelumBayar = (float) Penyewaan::query()
            ->where('id_penyewa', $user->id)
            ->where('status', '!=', 'ditolak')
            ->where('status_pembayaran', 'belum_bayar')
            ->sum('total_biaya_sewa');

        $dendaBelumLunas = (float) Pengembalian::query()
            ->where('status_denda', 'belum_lunas')
            ->whereHas('penyewaan', fn ($query) => $query->where('id_penyewa', $user->id))
            ->sum('total_denda');

        $katalogPreview = Barang::query()
            ->with('kategori:id_kategori,kode_kategori,nama_kategori,kode_warna')
            ->where('stok_tersedia', '>', 0)
            ->orderBy('nama_barang')
            ->limit(4)
            ->get([
                'id_barang',
                'id_kategori',
                'nama_barang',
                'merk_model',
                'tarif_sewa_harian',
                'denda_per_hari',
                'stok_tersedia',
                'deskripsi',
                'foto',
            ]);

        return Inertia::render('Penyewa/Dashboard', [
            'stats' => [
                'transaksiAktif' => $transaksiAktif,
                'kuotaMaksimal' => $this->settingService->maxActiveRentals(),
                'totalRiwayat' => $totalRiwayat,
                'katalogTersedia' => Barang::query()->where('stok_tersedia', '>', 0)->count(),
                'tagihanBelumLunas' => $tagihanSewaBelumBayar + $dendaBelumLunas,
            ],
            'katalogPreview' => $katalogPreview,
        ]);
    }
}
