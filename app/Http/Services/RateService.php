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
            $rate['default'] = false;

            if ($country == 'ar') {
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
                if($rate['IvaDetalle'] == 'Gravado a tasa básica') $rate['default'] = true;
            }

            if ($country == 'uy') {                
                if($rate['IvaDetalle'] == 'Exento de IVA') $rate['default'] = true;
                if($IvaCondition == 'PEQUY' && $rate['IvaDetalle'] == 'Literal E'){
                    $rate['default'] = true;
                    $rates = [];
                    $rates[] = $rate;
                }
            }

            if ($country == 'py') {
                if($IvaCondition == 'EMPPY' && $rate['Iva'] == 10) $rate['default'] = true;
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