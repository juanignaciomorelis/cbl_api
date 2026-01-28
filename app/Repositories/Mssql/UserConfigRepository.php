<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;

class UserConfigRepository
{
    public static function getStockDecimalCount(): int
    {
        $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesStock')->value('Valor');

        if ($value !== null && $value !== '') {
            return (int)$value;
        }

        return 2;
    }

    public function getInventoryValuation(): ?ConfiguracionUsuario
    {
        $config = ConfiguracionUsuario::where('Nombre', 'ValuacionInventario')->first();

        if ($config !== null) {
            return $config;
        }

        return null;
    }

    public static function getQuantityDecimals(): int
    {
        $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesImporte')->value('Valor');

        if ($value !== null && $value !== '') {
            return (int)$value;
        }

        return 2;
    }
}
