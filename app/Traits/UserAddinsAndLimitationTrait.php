<?php

namespace App\Traits;

use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Enums\Plans;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;
use App\Models\Usuario;

trait UserAddinsAndLimitationTrait
{
    public function hasAddinOrLimitation()
    {
        $planId = JWTAuth::plan();

        $country = JWTAuth::country();
        $addin = new UsuarioAddinRepository(JWTAuth::id(), $country);
        
        // Contar todos los addins relacionados con RUTs/CUITs según el país
        $addinsCount = $addin->hasCountRutCuitAddins(JWTAuth::user(), JWTAuth::planEndDate());
        
        if ($planId < 100) {
            $maxCompanies = $this->getMaxCompaniesByPlanAndCountry($planId, $country);
            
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

    private function getMaxCompaniesByPlanAndCountry(int $planId, string $country): int
    {
        return match([$planId, $country]) {
            [Plans::Full->value, 'ar'] => 3,
            [Plans::Full->value, 'cl'], [Plans::Full->value, 'uy'], [Plans::Full->value, 'py'] => 2,
            [Plans::Pro->value, 'ar'] => 2,
            default => 0
        };
    }
}