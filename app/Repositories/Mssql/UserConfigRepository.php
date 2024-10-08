<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;

class UserConfigRepository
{
    public function getStockDecimalCount(): int
    {
        $config = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesStock')
            ->value('Valor');

        return $config ? (int) $config : 2;
    }

    public function getInventoryValuation(): ?ConfiguracionUsuario
    {
        return ConfiguracionUsuario::where('Nombre', 'ValuacionInventario')->first();
    }

    public function getQuantityDecimals(): int
    {
        $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesImporte')->value('Valor');
        return $value ? $value->Valor : 2;
    }
}