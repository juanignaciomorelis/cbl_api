<?php

namespace App\Http\Services;

use App\Repositories\Mssql\ReceiptRepository;

class ReceiptService extends Service
{

    public function __construct(public ReceiptRepository $receiptRepository)
    {
    }

     public function getReceipts(array $queryParams = []){
         $this->defaultLimit($queryParams['limit'] ?? null);

         $query = $this->receiptRepository->getReceipts($queryParams);
         if ($queryParams['paginate'] ?? null){
             return $query->paginate($this->limit);
         }

         return $query->limit($this->limit)->get();
     }

}