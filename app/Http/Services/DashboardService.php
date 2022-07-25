<?php

namespace App\Http\Services;

use App\Models\Compras;

class DashboardService
{
    public function getFacturasPendientes(int $user_id, string $db_country)
    {   
        $results = Compras::on($db_country)->with('persona')->where([
            ['IDUsuario', '=', $user_id], 
            ['Saldo', '>', 0], 
            ['Tipo', '!=', 'NCA'], 
            ['Tipo', '!=', 'NCB'], 
            ['Tipo', '!=', 'NCC'], 
            ['Tipo', '!=', 'NCM'], 
            ['Tipo', '!=', 'NCE'], 
            ['Tipo', '!=', 'NCT']]);

        $facturasPendientes = new \stdClass();
        $facturasPendientes->Items = array();
        $facturasPendientes->TotalItems = $results->count();

        foreach ($results->orderBy('Fecha','DESC')->take(5)->get() as $factura) {
            $data = new \stdClass();
            $data->ID = $factura->IDCompra;
            $data->Fecha = date("d/m/Y", strtotime($factura->Fecha));
            $data->RazonSocial = strtoupper($factura->persona->NombreFantansia == "" ? $factura->persona->RazonSocial : $factura->persona->NombreFantansia);
            $data->Numero = "{$factura->Tipo} {$factura->NroFactura}";
            $data->ImporteTotalNeto = strval(number_format($factura->Saldo, 2, ",", "."));
            array_push($facturasPendientes->Items, $data);
        }

        return $facturasPendientes;
    }
}
