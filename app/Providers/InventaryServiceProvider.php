<?php

namespace App\Providers;

use App\Contracts\Inventory;
use App\Http\Controllers\InventariesController;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\ServiceProvider;
use App\Http\Services\InventaryAdditionalService;
use App\Http\Services\InventaryService;
use App\Repositories\Mssql\InventariosAdditionalRepository;
use App\Repositories\Mssql\InventariosRepository;
use Illuminate\Contracts\Support\DeferrableProvider;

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
                if(JWTAuth::check() && !JWTAuth::isAditional()) return new InventaryService(new InventariosRepository());
                return new InventaryService(new InventariosRepository());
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
