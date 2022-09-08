<?php

namespace App\Http\Services;

use App\Repositories\Mssql\ComprasRepository;
use App\Repositories\Mongo\ComprobantesRepository;

class DashboardService
{
    public function getPendingBills(int $user_id, string $db_country)
    {   
        $compras_repository = new ComprasRepository($user_id, $db_country);
        $results = $compras_repository->getPendingBillsBuilder();

        $pendingBills = new \stdClass();
        $pendingBills->Items = array();
        $pendingBills->TotalItems = $results->count();

        foreach ($results->orderBy('Fecha','DESC')->take(5)->get() as $factura) {
            $data = new \stdClass();
            $data->ID = $factura->IDCompra;
            $data->Fecha = date("d/m/Y", strtotime($factura->Fecha));
            $data->RazonSocial = strtoupper($factura->persona->NombreFantansia == "" ? $factura->persona->RazonSocial : $factura->persona->NombreFantansia);
            $data->Numero = "{$factura->Tipo} {$factura->NroFactura}";
            $data->ImporteTotalNeto = strval(number_format($factura->Saldo, 2, ",", "."));
            array_push($pendingBills->Items, $data);
        }

        return $pendingBills;
    }

    public function getPendingPayment(int $user_id, string $db_country)
    {   
        $collection_name = 'usuario.id.' . $user_id;
        $comprobantes_repository = new ComprobantesRepository($user_id, $db_country);
        $results = $comprobantes_repository->getPendingPayment($collection_name);

        return $results;
    }
}
