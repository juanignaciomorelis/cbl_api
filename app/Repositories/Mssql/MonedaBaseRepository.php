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


}