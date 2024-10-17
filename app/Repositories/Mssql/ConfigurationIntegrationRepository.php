<?php

namespace App\Repositories\Mssql;

use App\Models\ConfigurationIntegration;

class ConfigurationIntegrationRepository
{
    public function getInventoryIntegration(int $integrationId, bool $isFullFilment = false): ?int
    {
        $nameConfig = $isFullFilment ? 'idInventarioFullFilment' : 'idInventarioReserva';
        $inventoryIntegration = ConfigurationIntegration::where('IDIntegracion', $integrationId)
            ->where('Nombre', $nameConfig)
            ->value('Valor');
        if ((empty($inventoryIntegration) && $isFullFilment) || ($isFullFilment && $inventoryIntegration == 0)) {
            $inventoryIntegration = ConfigurationIntegration::where('IDIntegracion', $integrationId)
                ->where('Nombre', 'idInventarioReserva')
                ->value('Valor');
        }

        return $inventoryIntegration;
    }
}