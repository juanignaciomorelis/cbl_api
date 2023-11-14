<?php

namespace App\Repositories\Mssql;

use App\Models\InventarioAdicionales;
use App\Models\Inventario;
use App\Providers\Addons\Facades\JWTAuth;

class InventariosAdditionalRepository extends InventarioAdicionales
{   

    public function __construct(){
        parent::__construct();
    }


    public function getInventoriesByUser(){
        $inventaryAdditional = InventarioAdicionales::where('IDUsuarioAdicional', JWTAuth::aditionalId())->get()->pluck('IDInventario');
        
        return Inventario::where('IDUsuario', JWTAuth::id())->wherein('IDInventario',$inventaryAdditional)->active();
    }

}