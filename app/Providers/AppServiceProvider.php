<?php

namespace App\Providers;

use App\Models\InspeksiUnit;
use App\Models\MaintenanceLog;
use App\Models\Pengembalian;
use App\Models\Penyewaan;
use App\Models\Setting;
use App\Models\UnitBarang;
use App\Models\User;
use App\Observers\InspeksiUnitObserver;
use App\Observers\MaintenanceLogObserver;
use App\Observers\PengembalianObserver;
use App\Observers\PenyewaanObserver;
use App\Observers\SettingObserver;
use App\Observers\UnitBarangObserver;
use App\Observers\UserObserver;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureRateLimiting();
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
        InspeksiUnit::observe(InspeksiUnitObserver::class);
        User::observe(UserObserver::class);
        MaintenanceLog::observe(MaintenanceLogObserver::class);
    }

    /**
     * Configure production-hardening rate limiters for critical endpoints.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('demo-login', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('rental-checkout', function (Request $request): Limit {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('private-uploads', function (Request $request): Limit {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(15)->by($key);
        });

        RateLimiter::for('database-backup', function (Request $request): Limit {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });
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
