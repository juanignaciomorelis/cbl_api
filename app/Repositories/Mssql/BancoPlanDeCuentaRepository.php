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

    public function create() : BancoPlanDeCuenta
    {
        $banco_plan_de_cuenta = new BancoPlanDeCuenta();
        
        return $banco_plan_de_cuenta;
    }

}