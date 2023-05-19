<?php
namespace App\Repositories\Mssql;

use App\Models\PriceList;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;

class PriceListRepository extends PriceList{

    public function insertConceptProcedure($concept){
        $bindings = [ JWTAuth::id(), $concept ];
        DB::statement("exec ListaPreciosInsertarConcepto ?,?", $bindings);
    }
}
