<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteMaintenanceLogRequest;
use App\Http\Requests\StoreMaintenanceLogRequest;
use App\Models\MaintenanceLog;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\MaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    public function __construct(
        private readonly MaintenanceService $maintenanceService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', MaintenanceLog::class);

        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $lokasi = trim((string) $request->string('lokasi_gudang'));

        $logs = MaintenanceLog::query()
            ->with([
                'unit:id_unit,id_barang,kode_aset,nomor_seri,lokasi_gudang,kode_rak,status_unit,kondisi_fisik',
                'unit.barang:id_barang,id_kategori,nama_barang',
                'unit.barang.kategori:id_kategori,kode_kategori,kode_warna',
                'creator:id,name',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('jenis_kerusakan', 'like', "%{$search}%")
                        ->orWhere('vendor', 'like', "%{$search}%")
                        ->orWhereHas('unit', fn ($u) => $u->where('kode_aset', 'like', "%{$search}%"))
                        ->orWhereHas('unit.barang', fn ($b) => $b->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['dijadwalkan', 'dalam_servis', 'selesai'], true), fn ($q) => $q->where('status', $status))
            ->when($lokasi !== '', fn ($q) => $q->whereHas('unit', fn ($u) => $u->where('lokasi_gudang', $lokasi)))
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $eligibleUnits = UnitBarang::query()
            ->with([
                'barang:id_barang,id_kategori,nama_barang',
                'barang.kategori:id_kategori,kode_kategori,kode_warna',
            ])
            ->whereIn('status_unit', ['tersedia', 'rusak', 'perawatan'])
            ->orderBy('kode_aset')
            ->get(['id_unit', 'id_barang', 'kode_aset', 'lokasi_gudang', 'status_unit', 'kondisi_fisik']);

        $lokasiOptions = UnitBarang::query()
            ->select('lokasi_gudang')
            ->distinct()
            ->orderBy('lokasi_gudang')
            ->pluck('lokasi_gudang');

        $roiAnalytics = $this->maintenanceService->buildUnitRoiAnalytics();

        return Inertia::render('Admin/Maintenance/Index', [
            'logs' => $logs,
            'eligibleUnits' => $eligibleUnits,
            'lokasiOptions' => $lokasiOptions,
            'roiAnalytics' => $roiAnalytics,
            'summary' => [
                'dalamServis' => MaintenanceLog::query()->where('status', 'dalam_servis')->count(),
                'dijadwalkan' => MaintenanceLog::query()->where('status', 'dijadwalkan')->count(),
                'selesai' => MaintenanceLog::query()->where('status', 'selesai')->count(),
                'totalBiaya' => (float) MaintenanceLog::query()->sum('biaya'),
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
                'lokasi_gudang' => $lokasi,
            ],
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StoreMaintenanceLogRequest $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceLog::class);

        /** @var User $actor */
        $actor = $request->user();

        $log = $this->maintenanceService->createLog($request->validated(), $actor);

        return redirect()
            ->route('admin.maintenance.index')
            ->with('success', "Log perawatan untuk unit {$log->unit?->kode_aset} berhasil dicatat.");
    }

    public function start(MaintenanceLog $maintenanceLog): RedirectResponse
    {
        Gate::authorize('update', $maintenanceLog);

        $updated = $this->maintenanceService->startLog($maintenanceLog);

        return redirect()
            ->back()
            ->with('success', "Unit {$updated->unit?->kode_aset} berhasil masuk status perawatan (dalam servis).");
    }

    public function complete(CompleteMaintenanceLogRequest $request, MaintenanceLog $maintenanceLog): RedirectResponse
    {
        Gate::authorize('update', $maintenanceLog);

        $updated = $this->maintenanceService->completeLog($maintenanceLog, $request->validated());

        return redirect()
            ->back()
            ->with('success', "Perawatan unit {$updated->unit?->kode_aset} selesai. Status unit kembali Tersedia.");
    }
}
