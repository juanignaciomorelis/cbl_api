<?php

namespace App\Http\Services;

use App\Models\SaleCondition;
use App\Exceptions\ContabiliumException;
//use App\Repositories\Mssql\ReceiptRepository;

class SaleConditionService extends Service
{
    public function __construct()
    {
    }

     public function getSaleCondition(int $idUsuario, bool $active)
     {
         try{
             $salesCondition = SaleCondition::selectRaw('IDCondicionVenta as saleConditionId,'
                     . 'Nombre as name,'
                     . 'CASE WHEN PorDefecto = 0 THEN \'false\' ELSE \'true\' END AS [default]')
                     ->where('IDUsuario', $idUsuario);
             if($active) $salesCondition = $salesCondition->where('Activa', $active);

             return $salesCondition->get();

         } catch (Exception $ex) {
             throw new ContabiliumException('INTERNAL_CODE_ERROR');
         }
     }
}