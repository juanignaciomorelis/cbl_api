<?php

namespace App\Http\Services;

use App\Repositories\Mssql\CurrencyRepository;

class CurrencyService{

    public function __construct(public CurrencyRepository $repository){}

    public function getCurrencies(){
        $query = $this->repository->getCurrencies();

        $result = [];
        
        foreach ($query as $value) {
            
            $result[] = ['id' => (int)$value->IDMoneda,
                         'name' => $value->CodigoMoneda . ' - ' . $value->Descripcion,
                         'symbol' => $value->CodigoMoneda,
                         'default' => (bool)$value->PorDefecto,
                         'lastChangeType' => (double)$this->repository->lastChangeType($value->IDMoneda),
                         'enabled' => (bool)$value->Activa];
        }
        
        return $result;
    }
    
}