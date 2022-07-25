<?php

namespace App\Http\Services;

use App\Models\Compras;

class DashboardService
{
    public function getFacturasPendientes(int $user_id, string $db_country)
    {   
        $facturasPendientes = Compras::on($db_country)->where([
            ['IDUsuario', '=', $user_id], 
            ['Saldo', '>', 0], 
            ['Tipo', '!=', 'NCA'], 
            ['Tipo', '!=', 'NCB'], 
            ['Tipo', '!=', 'NCC'], 
            ['Tipo', '!=', 'NCM'], 
            ['Tipo', '!=', 'NCE'], 
            ['Tipo', '!=', 'NCT']])
            ->orderBy('Fecha','DESC')
            ->take(5)
            ->get();

        return $facturasPendientes;
    }
}
