<?php

namespace App\Http\Helper;

use App\Exceptions\ContabiliumException;
use App\Models\DashboardConfiguration;
use App\Providers\Addons\Facades\JWTAuth;

class DashboardWidgetHelper
{
    /**
     * Verifica si un widget está habilitado para un usuario adicional tipo B o C
     *
     * @param string $widgetName
     * @return void
     * @throws ContabiliumException
     */
    public static function validateWidgetEnabled(string $widgetName): void
    {
        $jwtDecode = JWTAuth::decode();
        
        // Solo validar para usuarios adicionales tipo B o C
        if (!isset($jwtDecode->is_additional) || !$jwtDecode->is_additional) {
            return; // No es usuario adicional, no validar
        }
        
        $userType = $jwtDecode->user_type ?? null;
        
        // Para usuarios tipo B y C, verificar en MongoDB si el widget está enabled
        $userId = (int) ($jwtDecode->userId ?? 0);
        $additionalId = isset($jwtDecode->additional_id) ? (int) $jwtDecode->additional_id : null;
        $country = $jwtDecode->country ?? 'ar';
        
        
        // Buscar configuración en MongoDB
        $query = DashboardConfiguration::forCountry($country);
        $config = $query->where('userId', $userId)
            ->where('additionalId', $additionalId)
            ->first();
        
        if (!$config || !isset($config->configuration) || !is_array($config->configuration)) {
            // Si no existe configuración, el widget no está habilitado
            return;
        }
        
        // Buscar el widget específico
        $widgetData = null;
        foreach ($config->configuration as $widget) {
            $widgetNameConfig = $widget['widgetName'] ?? '';
            if ($widgetNameConfig === $widgetName) {
                $widgetData = $widget;
                break;
            }
        }
        
        if ($widgetData === null) {
            // Widget no encontrado en la configuración
            throw new ContabiliumException('USER_NOT_ALLOWED');
        }
        
        // Validar planRestricted
        $planRestricted = (bool) ($widgetData['planRestricted'] ?? false);
        if ($planRestricted) {
            throw new ContabiliumException('USER_PLAN_NOT_ALLOWED');
        }

        if($userType === "B" || $userType === "C"){
            $widgetEnabled = (bool) ($widgetData['enabled'] ?? false);
            if (!$widgetEnabled) {
                throw new ContabiliumException('USER_NOT_ALLOWED');
            }
        }

        return;
        
    }
}

