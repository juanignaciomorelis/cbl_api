<?php

namespace App\Repositories\Mssql;

use App\Models\InventarioAdicionales;
use App\Models\Inventario;
use App\Models\Receipt;
use App\Providers\Addons\Facades\JWTAuth;

class InventariosAdditionalRepository extends InventarioAdicionales
{   

    public function __construct(){
        parent::__construct();
    }


    public function getInventoriesByUser(){
        $inventaryAdditional = InventarioAdicionales::where('IDUsuarioAdicional', JWTAuth::aditionalId())->get()->pluck('IDInventario');
        
        return Inventario::where('IDUsuario', JWTAuth::id())->wherein('IDInventario',$inventaryAdditional)->active()->orderBy('Nombre', 'ASC');
    }

    public function getLastInventoryBilled(){

        $comprobante = Receipt::with('inventory')
            ->where('IDUsuario', JWTAuth::id())
            ->whereNotNull('CAE')
            ->where('CAE', '!=', '')
            ->whereRaw('LOWER(UsuarioAlta) = ?', [JWTAuth::emailJwt()])
            ->orderBy('IDComprobante', 'desc')
            ->first();

        return !empty($comprobante) && !empty($comprobante->inventory) ? $comprobante->inventory : null;

    }

}