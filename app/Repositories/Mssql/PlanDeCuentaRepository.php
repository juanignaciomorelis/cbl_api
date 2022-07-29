<?php

namespace App\Repositories\Mssql;

use App\Models\PlanDeCuenta;
use Illuminate\Support\Facades\DB;


class PlanDeCuentaRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(array $plan_cuenta) : PlanDeCuenta
    {
        return PlanDeCuenta::on($this->country)->create($plan_cuenta);
    }

}