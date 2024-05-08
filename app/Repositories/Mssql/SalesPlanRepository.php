<?php

namespace App\Repositories\Mssql;

use App\Models\PlanDeCuenta;

class SalesPlanRepository
{
    public function getSalesPlanByName($name) {
        PlanDeCuenta::where('Nombre', $name)->first();
    }
}