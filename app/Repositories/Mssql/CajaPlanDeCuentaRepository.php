<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Cajas;
use App\Models\CajaPlanDeCuenta;

class CajaPlanDeCuentaRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create($caja_id, $plan_cuenta_id) : CajaPlanDeCuenta
    {
        return CajaPlanDeCuenta::on($this->country)->create([
            'IDCaja' => $caja_id,
            'IDPlanDeCuenta' => $plan_cuenta_id,
            'IDUsuario' => $this->user_id
        ]);

    }
}