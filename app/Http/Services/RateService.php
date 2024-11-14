<?php

namespace App\Http\Services;

use App\Models\Rate;

class RateService extends Service
{
    public function getRates($country, $IvaCondition)
    {
        $rates = Rate::all();

        foreach($rates as $rate) {
            //Rules https://contabilium.atlassian.net/wiki/spaces/CONTABILIU/pages/151355393/Tipos+de+IVA+en+Argentina+Chile+y+Uruguay
            if ($country == 'ar') {
                $rate['default'] = false;
                if($IvaCondition == 'RI' && $rate['Iva'] == 21) $rate['default'] = true;
                if($IvaCondition == 'NI' && $rate['Iva'] == 21) $rate['default'] = true;
                if($IvaCondition == 'EX' && $rate['Iva'] == 0) $rate['default'] = true;
                if($IvaCondition == 'MO' && $rate['Iva'] == 0){
                    $rate['default'] = true;
                    $rates = [];
                    $rates[] = $rate;
                }
            }

            if ($country == 'cl') {
                $rate['default'] = false;
                if($rate['IvaDetalle'] == 'Gravado a tasa básica') $rate['default'] = true;
            }

            if ($country == 'uy') {
                $rate['default'] = false;
                if($rate['IvaDetalle'] == 'Exento de IVA') $rate['default'] = true;
                if($IvaCondition == 'PEQUY' && $rate['IvaDetalle'] == 'Literal E'){
                    $rate['default'] = true;
                    $rates = [];
                    $rates[] = $rate;
                }
            }
        }
        
        return $rates;
    }
    
    public function showRate($id)
    {
        //
        return Rate::find($id);
    }
}