<?php

namespace App\Repositories\Mongo;

use App\Providers\Addons\Facades\JWTAuth;
use App\Models\UserLimitations;
use App\Models\PlanLimitations;

class LimitationsMongoRepository {
    public function getLimitations() {
        //Harcodeo las pruebas
        //return UserLimitations::where('userId', JWTAuth::id())->first();
        return UserLimitations::where('userId', 807)->first();
    }
}