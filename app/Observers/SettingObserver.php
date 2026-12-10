<?php

namespace App\Observers;

use App\Models\LogAktivitas;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;

class SettingObserver
{
    public function saved(Setting $setting): void
    {
        Setting::clearCache();

        if (! $setting->wasRecentlyCreated && ! $setting->wasChanged('value')) {
            return;
        }

        if (Auth::id() === null) {
            return;
        }

        LogAktivitas::query()->create([
            'id_user' => Auth::id(),
            'aksi' => 'UPDATE_PENGATURAN',
            'tabel_terkait' => 'settings',
            'id_referensi' => $setting->id,
            'deskripsi' => sprintf('Pengaturan toko "%s" (grup %s) diperbarui.', $setting->key, $setting->group),
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    public function deleted(Setting $setting): void
    {
        Setting::clearCache();
    }
}
