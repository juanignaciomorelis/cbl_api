<?php

namespace App\Traits;

use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Enums\AddinsEnum;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;

trait UserAddinsAndLimitationTrait
{
    public function hasAddinOrLimitation(bool $returnBool = false)
    {
        //Limitaciones y addins
        $limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
        $addin = new UsuarioAddinRepository(JWTAuth::id(), JWTAuth::country());

        $cuitLimitation = $limitation->getSpecificLimitation('cuits');
        $addinsCount = $addin->hasCountAddin(JWTAuth::user(), AddinsEnum::OneExtraCUIT, JWTAuth::planEndDate());

        $limitationAndAddins = $cuitLimitation['max'] + $addinsCount;
        
        $hasAddinOrLimitation = true;
        
        if ($cuitLimitation['totals'] >= $limitationAndAddins) {
            if ($returnBool) 
                $hasAddinOrLimitation = false;
            else
                throw new ContabiliumException('LIMITATIONS_CUIT_MAX_USAGE');
        }

        return $hasAddinOrLimitation;
    }

}