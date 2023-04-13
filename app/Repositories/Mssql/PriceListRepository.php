<?php
namespace App\Repositories\Mssql;

use App\Models\PriceList;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;

class PriceListRepository extends PriceList{

    public function insertConceptProcedure($concept){
        DB::select(DB::raw("exec ListaPreciosInsertarConcepto :IDUsuario, :IDConcepto"),[
            ':IDUsuario' => JWTAuth::id(),
            ':IDConcepto' => $concept,
        ]);
    }
}
