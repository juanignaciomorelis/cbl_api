<?php

namespace App\Providers;

use App\Contracts\Person;
use App\Http\Services\ClientService;
use App\Http\Services\PersonaService;
use App\Http\Services\ProviderService;
use Illuminate\Support\ServiceProvider;
use App\Http\Controllers\PersonController;
use App\Repositories\Mssql\PersonaRepository;
use Illuminate\Contracts\Support\DeferrableProvider;

class PeopleServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        
        $this->app->when(PersonController::class)
            ->needs(Person::class)
            ->give(function($app){
                return match (request()->type) {
                    "C" => new ClientService(new PersonaRepository()),
                    "P" => new ProviderService(new PersonaRepository()),
                    default => new PersonaService(new PersonaRepository()),
                };
            });

    }

    public function boot(){}
    
    public function provides()
    {
        return [Person::class];
    }
}
