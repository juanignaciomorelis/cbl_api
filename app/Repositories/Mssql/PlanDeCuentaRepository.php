<?php

namespace App\Repositories\Mssql;

use App\Models\PlanDeCuenta;


class PlanDeCuentaRepository
{
    private ?int $user_id;
    private ?string $country;

    public function __construct(int $user_id = null, $country = null)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(array $plan_cuenta) : PlanDeCuenta
    {
        return PlanDeCuenta::on($this->country)->create($plan_cuenta);
    }

    public function getAccountPlanById(?int $id): ?PlanDeCuenta
    {
        if (!$id) {
            return null;
        }
        return PlanDeCuenta::find($id);
    }

}
