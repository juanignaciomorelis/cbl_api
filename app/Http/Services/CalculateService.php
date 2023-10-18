<?php

namespace App\Http\Services;
use App\Repositories\Mssql\ConfiguracionUsuarioRepository;

class CalculateService extends Service
{
    //Service de testing para los calculos de precio
    
    public function __construct(public ConfiguracionUsuarioRepository $userConfig){}
    
    /*public function priceWithIva($unitPrice, $iva) {
        return $unitPrice * $this->calculatePercent($iva);
    }
    
    public function priceWithoutIva($unitPrice, $iva) {
        return $unitPrice / $this->calculatePercent($iva);
    }
    
    public function priceWithIvaAndProfitability($internalCost, $profitability, $iva) {
        $priceWithOutIva = $internalCost * $this->calculatePercent($profitability) + $internalCost;
        return $priceWithOutIva * $this->calculatePercent($iva);
    }
    
    public function priceWithoutIvaAndProfitability($internalCost, $profitability, $iva) {
        return $internalCost * $this->calculatePercent($profitability) + $internalCost;
    }*/
    
    public function calculatePrice($price, $iva, $profitability = null, $withIva = false) {
        //Metodo que calcula el precio con/sin IVA o precio con rentabilidad con/sin IVA
        $decimals = $this->userConfig->getImportDecimals();
        
        if ($profitability) { //Con rentabilidad
            $priceWithOutIva = $price * $this->calculatePercent($profitability) + $price; //Rentabilidad sin IVA
            $price = $withIva ? $priceWithOutIva * $this->calculatePercent($iva, true) : $price * $this->calculatePercent($profitability) + $price; //Rentabilidad con IVA
        } else { //Sin rentabilidad
            $price =  $withIva ? $price * $this->calculatePercent($iva, true) : $price / $this->calculatePercent($iva, true);
        }

        return round($price, $decimals); //Redondea con 2 o 3 decimales segun la config del usuario
        
        //TODO: Falta implementar la parte de combos

    }
    
    //TODO: Para combos se debe redondear con multiplos (investigar)
        
    private function calculatePercent($number, $iva = false){
        
        return $iva ? $number / 100 + 1 : $number / 100; # IVA / Rentabilidad
    }
}