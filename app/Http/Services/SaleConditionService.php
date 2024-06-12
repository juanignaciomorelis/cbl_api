<?php

namespace App\Http\Services;

use App\Models\SaleCondition;
//use App\Repositories\Mssql\ReceiptRepository;

class SaleConditionService extends Service
{

    public function __construct()
    {
    }

     public function getSaleCondition(int $idUsuario, bool $active){

         $salesCondition = SaleCondition::selectRaw('IDCondicionVenta as saleConditionId, Nombre as name')->where('IDUsuario', $idUsuario);
         
         if($active) $salesCondition = $salesCondition->where('Activa', $active);         
         
         return $salesCondition->get();

     }

}