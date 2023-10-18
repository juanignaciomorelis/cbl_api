<?php
namespace App\Http\Services;

use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;

use function PHPUnit\Framework\returnSelf;

class PriceService extends Service {

    public function __construct(public ConfiguracionUsuarioRepository $userConfig,){}

    public function finalPrice($price, $iva, $priceWithIva = false){
        $constIva = 1;

        if($iva > 0) 
            $constIva = $constIva + $iva / 100;

        $finalPrice = $priceWithIva ? ($price * $constIva) : ($price / $constIva); 

        return $finalPrice;
    }

    public function profitability($internalCost, $profitability){
        return $internalCost * ($profitability / 100 + 1);        
    }   
    
    public function finalPriceRound($finalPrice){
        $roundConfig   = Usuario::select('IDRedondeo')->where('IDUsuario', JWTAuth::id())->with('rounding', 'rounding:IDRedondeo,Numero')->first();
        $decimals   = $this->userConfig->getImportDecimals();

        if (($multiple = $roundConfig->rounding->Numero ?? 0) > 0) return (round($finalPrice / $multiple)) * $multiple;
        return round($finalPrice, $decimals);
    } 
}