<?php

namespace App\Providers;

use App\Http\Services\ClickHouseService;
use App\Http\Services\DashboardService;
use App\Repositories\ClickHouse\ClickHouseRepository;
use App\Repositories\ClickHouse\DashboardRepository;
use Illuminate\Support\ServiceProvider;
use Illuminate\Contracts\Support\DeferrableProvider;

class ClickHouseServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        // Registrar el repositorio base de ClickHouse
        $this->app->singleton(ClickHouseRepository::class, function ($app) {
            return new ClickHouseRepository();
        });

        // Registrar el repositorio de dashboard
        $this->app->singleton(DashboardRepository::class, function ($app) {
            return new DashboardRepository();
        });

        // Registrar el servicio principal de ClickHouse
        $this->app->singleton(ClickHouseService::class, function ($app) {
            return new ClickHouseService(
                $app->make(ClickHouseRepository::class),
                $app->make(DashboardRepository::class),
                $app->make(DashboardService::class)
            );
        });
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [
            ClickHouseRepository::class,
            DashboardRepository::class,
            ClickHouseService::class,
            DashboardService::class,
        ];
    }
}
