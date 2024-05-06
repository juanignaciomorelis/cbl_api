<?php

namespace App\Repositories\Mssql;

use App\Models\PriceList;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;

class PriceListRepository extends PriceList
{

    public function insertConceptProcedure($concept)
    {
        Transactions::runProcedure("exec dbo.ListaPreciosInsertarConcepto ?,?", [JWTAuth::id(), $concept]);
    }

    public function getPriceList($queryParams)
    {
        $query = PriceList::with('user');
        if ($queryParams['name'] ?? null) {
            $query->where('Nombre', 'like', "%{$queryParams['name']}%");
        }
        $query->orderBy('IDListaPrecio', 'DESC');
        $query->configQuery($queryParams);
        return $query;
    }
}
