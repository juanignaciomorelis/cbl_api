<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionPlanDeCuenta;

class AccountPlanConfigurationRepository
{
    public function getDefaultSalesFilterAccounts(int $userId): array
    {
        $accounts = [];

        $config = ConfiguracionPlanDeCuenta::where('IDUsuario', $userId)->first();

        if (!empty($config) && !empty($config->CtasFiltroVentas)) {
            $accounts = array_map('intval', explode(',', $config->CtasFiltroVentas));
        }

        return $accounts;
    }
}