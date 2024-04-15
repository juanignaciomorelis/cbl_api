<?php

namespace App\Http\Services;

use App\Models\SaleCondition;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\ReceiptRepository;

class SaleConditionService extends Service
{

    public function __construct()
    {
    }

     public function getSaleCondition(){
         return SaleCondition::selectRaw('IDCondicionVenta as saleConditionId, Nombre as name')->where('IDUsuario', JWTAuth::id())->get();
     }

}