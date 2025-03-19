<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;

class UserConfigRepository
{
    public static function getStockDecimalCount(): int
    {
        $config = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesStock')
            ->value('Valor');

        return $config ? (int) $config : 2;
    }

    public function getInventoryValuation(): ?ConfiguracionUsuario
    {
        return ConfiguracionUsuario::where('Nombre', 'ValuacionInventario')->first();
    }

    public static function getQuantityDecimals(): int
    {
        $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesImporte')->value('Valor');
        return $value ?: 2;
    }
}