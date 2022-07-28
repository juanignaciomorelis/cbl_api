<?php

namespace App\Repositories\Mssql;

use Illuminate\Support\Facades\DB;
use App\Models\Bancos;
use App\Models\BancoPlanDeCuenta;

class BancoPlanDeCuentaRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create($banco_id, $plan_cuenta_id) : BancoPlanDeCuenta
    {
        return BancoPlanDeCuenta::on($this->country)->create([
            'IDBanco' => $banco_id,
            'IDPlanDeCuenta' => $plan_cuenta_id,
            'IDUsuario' => $this->user_id
        ]);
    }

}