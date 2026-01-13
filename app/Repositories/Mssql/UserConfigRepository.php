<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;
use App\Models\Scopes\UserScope;
use App\Providers\Addons\Facades\JWTAuth;

class UserConfigRepository
{
    public static function getStockDecimalCount(): int
    {
        $user = JWTAuth::user();
        $parentId = JWTAuth::parentId() ?? $user->IDUsuarioPadre ?? null;

        // Intentar configuración del usuario actual (global scope aplicado)
        $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesStock')->value('Valor');

        if ($value !== null && $value !== '') {
            return (int)$value;
        }

        // Si no existe y hay parent, intentar configuración del padre sin el scope
        if (!empty($parentId)) {
            $parentValue = ConfiguracionUsuario::withoutGlobalScope(UserScope::class)
                ->where('Nombre', 'CantidadDecimalesStock')
                ->where('IDUsuario', (int)$parentId)
                ->value('Valor');

            return (int)($parentValue ?? 0);
        }

        // Por defecto 0 si no se encuentra
        return 0;
    }

    public function getInventoryValuation(): ?ConfiguracionUsuario
    {
        $user = JWTAuth::user();
        $parentId = JWTAuth::parentId() ?? $user->IDUsuarioPadre ?? null;

        // Intentar configuración del usuario actual (global scope aplicado)
        $config = ConfiguracionUsuario::where('Nombre', 'ValuacionInventario')->first();

        if ($config !== null) {
            return $config;
        }

        // Si no existe y hay parent, intentar configuración del padre sin el scope
        if (!empty($parentId)) {
            return ConfiguracionUsuario::withoutGlobalScope(UserScope::class)
                ->where('Nombre', 'ValuacionInventario')
                ->where('IDUsuario', (int)$parentId)
                ->first();
        }

        // Si no se encuentra, devolver null
        return null;
    }

    public static function getQuantityDecimals(): int
    {
        $user = JWTAuth::user();
        $parentId = JWTAuth::parentId() ?? $user->IDUsuarioPadre ?? null;

        // Intentar configuración del usuario actual (global scope aplicado)
        $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesImporte')->value('Valor');

        if ($value !== null && $value !== '') {
            return (int)$value;
        }

        // Si no existe y hay parent, intentar configuración del padre sin el scope
        if (!empty($parentId)) {
            $parentValue = ConfiguracionUsuario::withoutGlobalScope(UserScope::class)
                ->where('Nombre', 'CantidadDecimalesImporte')
                ->where('IDUsuario', (int)$parentId)
                ->value('Valor');

            return (int)($parentValue ?? 2);
        }

        // Por defecto 0 si no se encuentra
        return 0;
    }
}
