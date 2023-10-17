<?php
namespace App\Http\Services;

use App\Repositories\Mssql\ConfiguracionUsuarioRepository;

class PriceService extends Service {

    public function __construct(public ConfiguracionUsuarioRepository $userConfig,){}

    public function finalPrice($price, $iva, $priceWithIva = false){
        
        $decimals = $this->userConfig->getImportDecimals();
        $constIva = 1;

        if($iva > 0) 
            $constIva = $constIva + $iva / 100;

        $finalPrice = $priceWithIva ? ($price * $constIva) : ($price / $constIva); 

        return round($finalPrice, $decimals);
    }

    public function profitability($unitPrice, $profitability){
        return $unitPrice * ($profitability / 100 + 1);        
    }    
}