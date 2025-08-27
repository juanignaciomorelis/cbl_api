<?php

namespace App\Traits;

use App\Providers\Addons\Facades\JWTAuth;

trait ChildUserAuthorizeTrait
{
    private static $allowedPlans = [
        'Enterprise',
        'Full',
        'FullNew',
        'Pro',
        'ProNew',
        'Contable',
        'Free',
        'Standard',
        'Basic',
        'Prueba'
        ];
    
        public function childUserAuth(): bool
        {
            if (!JWTAuth::parentId()
                && JWTAuth::type() === 'A'
                && !JWTAuth::isAditional()
                && (JWTAuth::hasPlan(self::$allowedPlans))) {
                return true;
            }
        
            return false;
        }
}