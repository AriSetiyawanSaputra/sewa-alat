<?php

namespace App\Providers;

use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\Setting;
use App\Models\UnitBarang;
use App\Observers\PengembalianObserver;
use App\Observers\PenyewaanObserver;
use App\Observers\SettingObserver;
use App\Observers\UnitBarangObserver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerObservers();
    }

    /**
     * Register model observers for automatic audit trail logging.
     */
    protected function registerObservers(): void
    {
        Penyewaan::observe(PenyewaanObserver::class);
        Pengembalian::observe(PengembalianObserver::class);
        UnitBarang::observe(UnitBarangObserver::class);
        Setting::observe(SettingObserver::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
