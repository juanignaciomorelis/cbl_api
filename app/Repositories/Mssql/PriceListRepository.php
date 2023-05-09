<?php
namespace App\Repositories\Mssql;

use App\Models\PriceList;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;

class PriceListRepository extends PriceList{

    public function insertConceptProcedure($concept){
        $bindings = [ JWTAuth::id(), $concept ];
        DB::statement("exec ListaPreciosInsertarConcepto ?,?", $bindings);
    }
}
