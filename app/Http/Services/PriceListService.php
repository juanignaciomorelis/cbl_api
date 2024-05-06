<?php

namespace App\Http\Services;

use App\Repositories\Mssql\PriceListRepository;

class PriceListService extends Service
{

    public function __construct( public PriceListRepository $priceList,)
    {
    }

     public function getPriceList(array $queryParams = []){
         $this->defaultLimit($queryParams['limit'] ?? null);

         $query = $this->priceList->getPriceList($queryParams);
         if ($queryParams['paginate'] ?? null){
             return $query->paginate($this->limit);
         }

         return $query->limit($this->limit)->get();
     }

}