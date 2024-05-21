<?php

namespace App\Repositories\Mssql;

use App\Models\PlanDeCuenta;

class SalesPlanRepository
{
    public function getSalesPlanByName($name) {
        return PlanDeCuenta::where('Nombre', $name)->first();
    }
    
    public function getSalesPlanByCode($code) {
        return PlanDeCuenta::where('Codigo', $code)->first();
    }
}