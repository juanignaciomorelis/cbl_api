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
        
        if (!isset($jwtDecode->is_additional) || !$jwtDecode->is_additional) {
            return;
        }
        
        $userType = $jwtDecode->user_type ?? null;
        
        $userId = (int) ($jwtDecode->userId ?? 0);
        $additionalId = isset($jwtDecode->additional_id) ? (int) $jwtDecode->additional_id : null;
        $country = $jwtDecode->country ?? 'ar';
        
        
        $query = DashboardConfiguration::forCountry($country);
        $config = $query->where('userId', $userId)
            ->where('additionalId', $additionalId)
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
        
        if ($widgetData === null) {
            throw new ContabiliumException('USER_NOT_ALLOWED');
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

