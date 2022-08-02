<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\PlanesPagos;
use App\Models\Usuario;

class PlanesPagosRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function createInitial() : PlanesPagos
    {
        $now = date('Y-m-d H:i:s');

        return PlanesPagos::on($this->country)->create([
            'IDUsuario'         => $this->user_id,
            'IDPlan'            => 6,
            'FechaDeAlta'       => $now,
            'FechaDePago'       => $now,
            'ImportePagado'     => 0,
            'FormaDePago'       => "-",
            'PagoAnual'         => false,
            'Foto'              => "",
            'NroReferencia'     => "",
            'FechaInicioPlan'   => $now,
            'FechaFinPlan'      => date('Y-m-d', strtotime(date('Y-m-d H:i:s') . ' + 10 days')), //consultar si es esta cantidad de dias
            'Estado'            => "Aceptado",
            'IDCodigoPromocion' => "",
            'UpgradePlan'       => "",
        ]);
        
    }

}