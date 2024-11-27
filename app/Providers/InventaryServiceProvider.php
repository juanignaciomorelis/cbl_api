<?php

namespace App\Providers;

use App\Contracts\Inventory;
use App\Http\Controllers\InventariesController;
use App\Http\Services\InventaryAdditionalService;
use App\Http\Services\InventoryService;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\InventariosAdditionalRepository;
use App\Repositories\Mssql\InventariosRepository;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

class InventaryServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->when(InventariesController::class)
            ->needs(Inventory::class)
            ->give(function($app){
                if(JWTAuth::check() && JWTAuth::isAditional()) return new InventaryAdditionalService(new InventariosAdditionalRepository());
                if(JWTAuth::check() && !JWTAuth::isAditional()) return new InventoryService(new InventariosRepository());
                return new InventoryService(new InventariosRepository());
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


    public function provides()
    {
        return [Inventory::class];
    }
}
