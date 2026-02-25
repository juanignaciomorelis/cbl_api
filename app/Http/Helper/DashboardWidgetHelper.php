<?php

namespace App\Http\Helper;

use App\Exceptions\ContabiliumException;
use App\Models\DashboardConfiguration;
use App\Providers\Addons\Facades\JWTAuth;
use App\Models\UsuariosAdicionales;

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
        $userType = $jwtDecode->user_type ?? null;
        $userId = (int) ($jwtDecode->userId ?? 0);
        $additionalId = isset($jwtDecode->additional_id) ? (int) $jwtDecode->additional_id : null;
        $country = $jwtDecode->country ?? 'ar';
        
        if (!isset($jwtDecode->is_additional) || !$jwtDecode->is_additional || $userType === "A") {
            return;
        }
        
        $realParentUserId = UsuariosAdicionales::on($country)
                ->where('IDUsuarioAdicional', $additionalId)
                ->where('Activo', true)
                ->value('IDUsuario');

        $query = DashboardConfiguration::forCountry($country);

        $configuration = $query->where('userId', (int) $realParentUserId)
            ->where('additionalId', (int) $additionalId)
            ->first();

        if (!$config || !isset($config->configuration) || !is_array($config->configuration)) {
            return;
        }
        
        $widgetData = null;
        foreach ($config->configuration as $widget) {
            $widgetNameConfig = $widget['widgetName'] ?? '';
            if ($widgetNameConfig === $widgetName) {
                $widgetData = $widget;
                break;
            }
        }
        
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

