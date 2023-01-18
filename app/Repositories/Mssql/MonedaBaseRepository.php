<?php

namespace App\Repositories\Mssql;

use App\Models\MonedaBase;

class MonedaBaseRepository
{   
    public static function getCurrencyByCountry(string $country) : MonedaBase
    {
        $currencySimbol = config('countries.currency')[$country];
        return MonedaBase::on($country)->where('CodigoMoneda', $currencySimbol)->first();   
    }


    public static function getSymbol(string $country, int $monedaBaseId)
    {
        $baseCurrency = MonedaBase::on($country)->where('IDMonedaBase', $monedaBaseId)->first();

        $symbol = '$';
    
        if(!is_null($baseCurrency)){
            $symbol = $baseCurrency->CodigoMoneda;
        }
        
        return $symbol;
    }


}