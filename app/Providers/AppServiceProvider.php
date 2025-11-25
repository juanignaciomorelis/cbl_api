<?php

namespace App\Providers;

use App\Domain\Services\Net\NetService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\JsonResource;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        JsonResource::withoutWrapping();
        Validator::extend('alpha_spaces', function ($attribute, $value) {

            // This will only accept alpha and spaces.
            // If you want to accept hyphens use: /^[\pL\s-]+$/u.
            return preg_match('/^[\pN\pL\s]+$/u', $value);
        });
        
        Validator::extend('max_decimals', function ($attribute, $value, $parameters) {

            $integer = $parameters[0];
            $decimal = $parameters[1] ?? 3;
            // This will only accept alpha and spaces.
            // If you want to accept hyphens use: /^[\pL\s-]+$/u.
            return preg_match('/^(?!0\d)\d{1,'.$integer.'}(?:\.\d{1,'.$decimal.'})?$/u', $value);
        });

        //Validacion que no acepta string con espacios
        Validator::extend('without_spaces', function($attribute, $value){
            return preg_match('/^\S*$/u', $value);
        });

        Collection::macro('paginate', function ($perPage, $total = null, $page = null, $pageName = 'page') {
            $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);

            return new LengthAwarePaginator(
                $total ? $this : $this->forPage($page, $perPage)->values(),
                $total ?: $this->count(),
                $perPage,
                $page,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => $pageName,
                ]
            );
        });

        // This macro is used to connect to the .NET service
        Http::macro('net', function () {
            return NetService::httpClient()->withToken(NetService::fetchAndCacheUserToken());
        });
    }
}
