<?php

namespace App\Traits;

use App\Providers\Addons\Facades\JWTAuth;

trait ChildUserAuthorizeTrait
{
    public function childUserAuth()
    {
        if (!JWTAuth::parentId()
            && JWTAuth::type() === 'A'
            && !JWTAuth::isAditional()
            && (JWTAuth::hasPlan("Enterprise")
                || JWTAuth::hasPlan("Full")
                || JWTAuth::hasPlan("FullNew")
                || JWTAuth::hasPlan("Pro")
                || JWTAuth::hasPlan("ProNew")
                || JWTAuth::hasPlan("Contable")
                || JWTAuth::hasPlan("Free")
                || JWTAuth::hasPlan("Standard")
                || JWTAuth::hasPlan("Basic")
                || JWTAuth::hasPlan("Prueba"))
            )
            return true;
    }
}