<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly MasterDataService $masterDataService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->string('search'));
        $role = trim((string) $request->string('role'));
        $status = trim((string) $request->string('status'));
        $kycStatus = trim((string) $request->string('kyc_status'));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nik_identitas', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%")
                        ->orWhere('no_whatsapp', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, ['admin', 'petugas', 'penyewa'], true), fn ($q) => $q->where('role', $role))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true)->where('is_blacklisted', false))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($status === 'blacklisted', fn ($q) => $q->where('is_blacklisted', true))
            ->when(
                in_array($kycStatus, ['belum_lengkap', 'menunggu_verifikasi', 'terverifikasi', 'ditolak'], true),
                fn ($q) => $q->where('kyc_status', $kycStatus),
            )
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'nik_identitas' => $user->nik_identitas,
                'role' => $user->role,
                'no_hp' => $user->no_hp,
                'no_whatsapp' => $user->no_whatsapp,
                'alamat' => $user->alamat,
                'kyc_status' => $user->kyc_status ?? 'belum_lengkap',
                'kyc_catatan' => $user->kyc_catatan,
                'has_kyc_foto' => is_string($user->kyc_foto_path) && $user->kyc_foto_path !== '',
                'is_active' => $user->is_active,
                'is_blacklisted' => (bool) $user->is_blacklisted,
                'blacklist_alasan' => $user->blacklist_alasan,
                'suspended_at' => $user->suspended_at?->toISOString(),
                'created_at' => $user->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'kycPendingCount' => User::query()->where('kyc_status', 'menunggu_verifikasi')->count(),
            'blacklistedCount' => User::query()->where('is_blacklisted', true)->count(),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
                'kyc_status' => $kycStatus,
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $user = $this->masterDataService->createUser($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->masterDataService->updateUser($user, $request->validated(), $actor);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Data pengguna {$updated->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $this->masterDataService->toggleUserActive($user, $actor);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', (string) collect($e->errors())->flatten()->first());
        }

        $statusLabel = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$updated->name} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $name = $user->name;
            $this->masterDataService->deleteUser($user, $actor);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', (string) collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna {$name} berhasil dihapus.");
    }
}
