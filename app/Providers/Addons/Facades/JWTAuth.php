<?php 
namespace App\Providers\Addons\Facades;

use Illuminate\Support\Facades\Facade;

class JWTAuth extends Facade{
    protected static function getFacadeAccessor(){return 'Jwtauth';}
}