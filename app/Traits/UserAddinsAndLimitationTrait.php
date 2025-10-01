<?php

namespace App\Traits;

use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Enums\Plans;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use App\Models\Usuario;
use App\Http\Services\UserService;

trait UserAddinsAndLimitationTrait
{
    public function hasAddinOrLimitation()
    {
        $planId = JWTAuth::plan();

        $country = JWTAuth::country();
        $addin = new UsuarioAddinRepository(JWTAuth::id(), $country);
        
        $addinsCount = $addin->countRutCuitAddins(JWTAuth::user(), JWTAuth::planEndDate());
        
        if ($planId < 100) {
            $maxCompanies = UserService::getMaxCompaniesByPlanAndCountry($planId, $country);
            
            $maxCompaniesWithAddins = $maxCompanies + $addinsCount;
            
            $currentCompanies = Usuario::on(JWTAuth::country())
                ->where('IDUsuarioPadre', JWTAuth::id())
                ->where('Activo', true)
                ->count();

            return $currentCompanies < $maxCompaniesWithAddins;
        }
        
        $limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
        $cuitLimitation = $limitation->getSpecificLimitation('cuits');

        $limitationAndAddins = $cuitLimitation['max'] + $addinsCount;

        return $cuitLimitation['totals'] < $limitationAndAddins;
    }

    
}