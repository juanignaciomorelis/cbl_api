<?php

namespace App\Http\Services;

use App\Repositories\Mssql\PurchaseOrderRepository;

class PurchaseOrderService extends Service
{
    public function __construct(public PurchaseOrderRepository $purchaseOrderRepository)
    {
        parent::__construct();
    }

     public function getAll(array $queryParams = []){
         $this->defaultLimit($queryParams['limit'] ?? null);

         $query = $this->purchaseOrderRepository->getAll($queryParams);
         if ($queryParams['paginate'] ?? null){
             return $query->paginate($this->limit);
         }

         return $query->limit($this->limit)->get();
     }

}