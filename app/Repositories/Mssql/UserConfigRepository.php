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

        // Si hay parentId, desactivar el UserScope para poder consultar la configuración del padre
        if (!empty($parentId)) {
            $query = ConfiguracionUsuario::withoutGlobalScope(UserScope::class)->where('Nombre', 'CantidadDecimalesStock')
                ->where('IDUsuario', (int)$parentId);
        } else {
            // Sin parent, usar el comportamiento por defecto (el Global Scope UserScope filtrará por usuario actual)
            $query = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesStock');
        }

        $value = $query->value('Valor');
        return (int)($value ?? 0);
    }

    public function getInventoryValuation(): ?ConfiguracionUsuario
    {
        $user = JWTAuth::user();
        $parentId = JWTAuth::parentId() ?? $user->IDUsuarioPadre ?? null;

        if (!empty($parentId)) {
            $query = ConfiguracionUsuario::withoutGlobalScope(UserScope::class)->where('Nombre', 'ValuacionInventario')
                ->where('IDUsuario', (int)$parentId);
        } else {
            $query = ConfiguracionUsuario::where('Nombre', 'ValuacionInventario');
        }

        return $query->first();
    }

    public static function getQuantityDecimals(): int
    {
        $user = JWTAuth::user();
        $parentId = JWTAuth::parentId() ?? $user->IDUsuarioPadre ?? null;

        if (!empty($parentId)) {
            $query = ConfiguracionUsuario::withoutGlobalScope(UserScope::class)->where('Nombre', 'CantidadDecimalesImporte')
                ->where('IDUsuario', (int)$parentId);
        } else {
            $query = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesImporte');
        }

        $value = $query->value('Valor');
        return (int)($value ?: 2);
    }
}
