<?php

namespace App\Http\Services;

use App\Repositories\Mssql\CurrencyRepository;

class CurrencyService{

    public function __construct(public CurrencyRepository $repository){}

    public function getCurrencies(){
        $query = $this->repository->getCurrencies();

        $result = [];
        
        foreach ($query as $value) {
            
            $result[] = ['id' => (int)$value->id,
                         'name' => $value->nombre . ' - ' . $value->descripcion,
                         'symbol' => $value->codigo,
                         'default' => (bool)$value->porDefecto,
                         'lastChangeType' => (float)$this->repository->lastChangeType($value->id),
                         'enabled' => (int)$value->activa];
        }
        
        return $result;
    }    
    
}