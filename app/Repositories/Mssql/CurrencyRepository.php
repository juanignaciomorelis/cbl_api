<?php

namespace App\Repositories\Mssql;

use App\Models\Currency;
use App\Models\UserChangeTypes;
//use App\Models\Scopes\UserScope;

class CurrencyRepository extends Currency{
    
    private $idUsuario = 26; //Remplazar por el UserScope
    
    public function getCurrencies(){
        $currencies = Currency::select('Monedas.IDMoneda AS id',
                'MonedasBase.CodigoMoneda AS nombre',
                'MonedasBase.Descripcion AS descripcion',
                'Monedas.PorDefecto AS porDefecto',
                'MonedasBase.CodigoMoneda AS codigo',
                'Monedas.Activa AS activa')
                ->join('MonedasBase', 'Monedas.IDMonedaBase', '=', 'MonedasBase.IDMonedaBase')
                ->where('Monedas.IDUsuario', $this->idUsuario)
                ->orderBy('nombre', 'desc')
                ->get();
        
        return $currencies;
    }
    
    public function lastChangeType($idMoneda) {
        $changeType = UserChangeTypes::select('Valor as valor')
                ->where('IDUsuario', $this->idUsuario)
                ->where('IDMoneda', $idMoneda)
                ->orderBy('IDTipoDeCambioUsuario', 'desc')
                ->first();
        
        $changeTypeResult = (is_null($changeType)) ? 0:$changeType->valor;
        
        return $changeTypeResult;
    }
    
}