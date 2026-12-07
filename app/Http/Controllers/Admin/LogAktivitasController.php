<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LogAktivitasController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $idUser = trim((string) $request->string('id_user'));
        $aksi = trim((string) $request->string('aksi'));
        $tabelTerkait = trim((string) $request->string('tabel_terkait'));
        $tglMulai = trim((string) $request->string('tgl_mulai'));
        $tglSelesai = trim((string) $request->string('tgl_selesai'));

        $logs = LogAktivitas::query()
            ->with('user:id,name,email,role')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('deskripsi', 'like', "%{$search}%")
                        ->orWhere('aksi', 'like', "%{$search}%")
                        ->orWhere('tabel_terkait', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%");
                });
            })
            ->when($idUser !== '', fn ($q) => $q->where('id_user', (int) $idUser))
            ->when($aksi !== '', fn ($q) => $q->where('aksi', $aksi))
            ->when($tabelTerkait !== '', fn ($q) => $q->where('tabel_terkait', $tabelTerkait))
            ->when($tglMulai !== '', fn ($q) => $q->whereDate('created_at', '>=', $tglMulai))
            ->when($tglSelesai !== '', fn ($q) => $q->whereDate('created_at', '<=', $tglSelesai))
            ->orderByDesc('id_log')
            ->paginate(15)
            ->withQueryString();

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $aksiOptions = LogAktivitas::query()
            ->select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        $tabelOptions = LogAktivitas::query()
            ->select('tabel_terkait')
            ->distinct()
            ->orderBy('tabel_terkait')
            ->pluck('tabel_terkait');

        return Inertia::render('Admin/LogAktivitas/Index', [
            'logs' => $logs,
            'users' => $users,
            'aksiOptions' => $aksiOptions,
            'tabelOptions' => $tabelOptions,
            'filters' => [
                'search' => $search,
                'id_user' => $idUser,
                'aksi' => $aksi,
                'tabel_terkait' => $tabelTerkait,
                'tgl_mulai' => $tglMulai,
                'tgl_selesai' => $tglSelesai,
            ],
        ]);
    }
}
