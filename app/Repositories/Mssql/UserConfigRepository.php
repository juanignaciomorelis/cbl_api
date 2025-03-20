<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;

class UserConfigRepository
{
    public static function getStockDecimalCount(): int
    {
        return (int)ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesStock')
            ->value('Valor');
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