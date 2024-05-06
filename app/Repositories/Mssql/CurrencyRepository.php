<?php

namespace App\Repositories\Mssql;

use App\Models\Currency;
use App\Models\UserChangeTypes;

class CurrencyRepository extends Currency{
    
    public function __construct(){parent::__construct();}    
    
    public function getCurrencies(){        
        $currencies = Currency::join('MonedasBase', 'Monedas.IDMonedaBase', '=', 'MonedasBase.IDMonedaBase')
                ->orderBy('CodigoMoneda', 'desc')
                ->get();
        
        return $currencies;
    }
    
    public function lastChangeType($idMoneda) {
        $changeType = UserChangeTypes::where('IDMoneda', $idMoneda)
                ->orderBy('IDTipoDeCambioUsuario', 'desc')
                ->first();
        
        $changeTypeResult = (is_null($changeType)) ? 0:$changeType->Valor;
        
        return $changeTypeResult;
    }

    public function getCurrency($id){
        return Currency::find($id);
    }
    
    public function getCurrencyByCode(string $code) {
        return Currency::join('MonedasBase', 'Monedas.IDMonedaBase', '=', 'MonedasBase.IDMonedaBase')
                ->where('MonedasBase.CodigoISO', $code)
                ->first();
    }
    
}