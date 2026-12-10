<?php

namespace App\Http\Middleware;

use App\Services\NotificationService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'demoMode' => fn () => (bool) config('app.demo_mode', false),
            'appSettings' => fn () => app(SettingService::class)->publicSettings(),
            'auth' => [
                'user' => $user !== null ? [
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
                    'email_verified_at' => $user->email_verified_at,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ] : null,
            ],
            'notifications' => fn () => $user !== null
                ? app(NotificationService::class)->summaryForUser($user)
                : ['unread_count' => 0, 'items' => []],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'receipt_penyewaan' => fn () => $request->session()->get('receipt_penyewaan'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
