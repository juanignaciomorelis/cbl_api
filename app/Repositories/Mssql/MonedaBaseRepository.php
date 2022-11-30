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


    public static function getSymbol(int $monedaId)
    {
        $baseCurrency = MonedaBase::where('IDMonedaBase', $monedaId)->first();
        $symbol = '$';

        if(!is_null($baseCurrency)){
            $symbol = $baseCurrency->CodigoMoneda;
        }
        
        return $symbol;
    }


}