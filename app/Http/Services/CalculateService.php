<?php

namespace App\Http\Services;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;
use App\Providers\Addons\Facades\JWTAuth;
use App\Models\Usuario;

class CalculateService extends Service
{
    //Service para los calculos de precio
    
    public $decimals = 0;
    
    public function __construct(public ConfiguracionUsuarioRepository $userConfig){
        $this->decimals = $this->userConfig->getImportDecimals();
    }
    
    public function calculatePrice($price, $iva, $profitability, $withIva = false) {

        //Metodo que calcula el precio con/sin IVA o precio con rentabilidad con/sin IVA
        
        if ($profitability) { //Con rentabilidad
            $priceWithOutIva = $price * $this->calculatePercent($profitability) + $price; //Rentabilidad sin IVA
            $price = $this->roundWithMultiple($withIva ? $priceWithOutIva * $this->calculatePercent($iva, true) : $priceWithOutIva); //Rentabilidad con IVA
        } else { //Sin rentabilidad
            $price =  round($withIva ? $price * $this->calculatePercent($iva, true) : $price / $this->calculatePercent($iva, true), $this->decimals);
        }

        return $price; //Redondea con 2 o 3 decimales segun la config del usuario
        
        //TODO: Falta implementar la parte de combos

    }
    
    public function roundWithMultiple($price) {
        
        $multiple = Usuario::on(JWTAuth::country())
                ->select('IDRedondeo')
                ->where('IDUsuario', JWTAuth::id())
                ->with('rounding', 'rounding:IDRedondeo,Numero')
                ->first()->rounding->Numero;
        
        return ($multiple > 0) ? round($price / $multiple) * $multiple : $price;

    }
    
    public static function calculateIva($precioUnitario, $iva){
        return $precioUnitario * (1 + $iva/100);
    }
    
    private function calculatePercent($number, $iva = false){
        return $iva ? $number / 100 + 1 : $number / 100; # IVA / Rentabilidad
    }
}