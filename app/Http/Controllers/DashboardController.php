<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\DashboardService;
use App\Http\Requests\ReadNotificationRequest;
use App\Http\Requests\ChangeTypeRequest;
use App\Http\Requests\DashboardConfigurationRequest;
use App\Models\DashboardConfiguration;
use App\Models\PlanConfiguration;
use App\Models\Usuario;
use App\Enums\Plans;
use App\Exceptions\ContabiliumException;

class DashboardController extends Controller
{
    public function getPendingBills(Request $request)
    {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $pendingBills = $dashboard_service->getPendingBills(
                $jwt_decode->userId,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0,
                $jwt_decode->user_type,
                $jwt_decode->country
        );

        return $pendingBills;
    }

    public function getPendingPayment(Request $request)
    {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $pendingPayment = $dashboard_service->getPendingPayment(
                $jwt_decode->userId,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0,
                $jwt_decode->user_type,
                $jwt_decode->country
        );

        if ( in_array("Error", $pendingPayment)) {
            return response(null,403);
        }


        return response()->json($pendingPayment, 200);
    }

    public function getSavingBanks(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        if (isset($jwt_decode->plan_id) && (
            $jwt_decode->plan_id == Plans::Freemium->value || 
            $jwt_decode->plan_id == Plans::Basic->value || 
            $jwt_decode->plan_id == Plans::BasicNew->value)) {
            throw new ContabiliumException('USER_PLAN_NOT_ALLOWED');
        }

        $savingBanks = ['savingBanks' => $dashboard_service->getSavingBanks(
            $jwt_decode->userId,
            $jwt_decode->user_type,
            $jwt_decode->is_additional,
            $jwt_decode->additional_id ?? 0,
            $jwt_decode->plan_name,
            $jwt_decode->country)
        ];

        if (in_array("Error", $savingBanks['savingBanks'])) {
            return response(null,403);
        }

        return response()->json($savingBanks, 200);
    }
    

    public function getChangeType(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $changeType = $dashboard_service->getChangeType($jwt_decode->userId, $jwt_decode->country);

        return response()->json($changeType, 200);
    }


    public function updateChangeType(ChangeTypeRequest $request) {
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));

        $dashboardService = new DashboardService();
        $update = $dashboardService->updateChangeType($jwtDecode->userId, $request, $jwtDecode->country);

        $message = $update ? null : ['error' => 'Error while update user change type'];
        
        return response($message, ($update ? 200 : 400));
    }


    public function getNotifications(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $notifications = $dashboard_service->getNotifications(
                $jwt_decode->userId,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0,
                $jwt_decode->country
        );
        
        $notifications = ['getNotifications' => $notifications];

        return response()->json($notifications, 200);
    }


    public function readNotification(ReadNotificationRequest $request) {
        $dashboardService = new DashboardService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));

        $updateAlert = $dashboardService->readNotifications(
            $jwtDecode->userId,
            $jwtDecode->country,
            $request->IdAlert
        );

        return $updateAlert ? response(null,200) : response(null,403);

    }


    public function ComparativeSales(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $comparativeSales = $dashboard_service->ComparativeSales(
                $jwt_decode->userId,
                $jwt_decode->user_type,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0,
                $jwt_decode->country
        );

        if (in_array("Error", $comparativeSales)) {
            return response(null,403);
        }

        return response()->json($comparativeSales, 200);
    }


    public function salesVsBuys(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $salesVsBuys = $dashboard_service->salesVsBuys(
                $jwt_decode->userId,
                $jwt_decode->user_type,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0,
                $jwt_decode->country
        );

        if (in_array("Error", $salesVsBuys)) {
            return response(null,403);
        }

        return response()->json($salesVsBuys, 200);
    }


    public function AnnualSales(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $annualSales = $dashboard_service->AnnualSales(
                $jwt_decode->userId,
                $jwt_decode->user_type,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0,
                $jwt_decode->country
        );
            
        if (in_array("Error", $annualSales)) {
            return response(null,403);
        }
        if (in_array(400, $annualSales)) {
            return response()->json($annualSales[0], 400);
        }
    
        return response()->json($annualSales, 200);
    }

    public function closedPopUp(Request $request) {
        $dashboardService   = new DashboardService();
        $jwtService         = $this->mockJwtService();
        $jwtDecode          = $jwtService->decode($request->header('Authorization'));

        $closedPopUp = $dashboardService->closedPopUp(
            $jwtDecode->userId,
            $jwtDecode->user_type,
            $jwtDecode->parent_id,
            $jwtDecode->automatic_debit,
            $jwtDecode->plan_days_expired,
            $jwtDecode->country
        );

        return $closedPopUp;
    }

    public function expiredPlanNotifications(Request $request) {

        $dashboardService   = new DashboardService();
        $jwtService         = $this->mockJwtService();
        $jwtDecode          = $jwtService->decode($request->header('Authorization'));

        $showNotifications          = $dashboardService->ShowNotifications(
            $jwtDecode->userId,
            $jwtDecode->user_type,
            $jwtDecode->parent_id,
            $jwtDecode->automatic_debit,
            $jwtDecode->plan_days_expired,
            $jwtDecode->country
        );

        return $showNotifications;
    }

    public function getAccountSetupProgress(Request $request) {
        $dashboardService = new DashboardService();
        $jwtService = $this->mockJwtService();
        $jwtDecode = $jwtService->decode($request->header('Authorization'));

        $setupProgress = $dashboardService->getAccountSetupProgress(
            $jwtDecode->userId,
            $jwtDecode->user_type,
            $jwtDecode->country
        );

        return response()->json($setupProgress->toArray(), 200);
    }

    public function getPendingPaymentModal(Request $request) {
        $dashboardService = new DashboardService();
        $jwtService = $this->mockJwtService();
        $jwtDecode = $jwtService->decode($request->header('Authorization'));

        $modalData = $dashboardService->getPendingPaymentModal(
            $jwtDecode->userId,
            $jwtDecode->country
        );

        return response()->json($modalData, 200);
    }

    /**
     * Obtiene la configuración del dashboard para un usuario
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConfiguration(Request $request) {
        $jwtService = $this->mockJwtService();
        $jwtDecode = $jwtService->decode($request->header('Authorization'));

        // El middleware 'auth' ya valida el JWT, solo extraemos los datos
        $userId = (int) $jwtDecode->userId;
        $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
        $country = $jwtDecode->country ?? 'ar'; // Por defecto 'ar' si no viene en el JWT

        // Usar colección dinámica users-[country]
        $model = DashboardConfiguration::forCountry($country);
        
        // Buscar la configuración por userId (country está implícito en la colección)
        $configuration = $model->where('userId', $userId)->first();

        // Obtener plan del usuario desde el JWT
        $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;

        // Validar si el planId del JWT es distinto del guardado en MongoDB
        $storedPlanId = isset($configuration->planId) ? (int) $configuration->planId : null;
        $planChanged = $planId !== null && $storedPlanId !== null && $planId !== $storedPlanId;

        // Si no existe configuración o el plan cambió, crear/actualizar con configuración por defecto
        if (!$configuration || $planChanged) {
            // Obtener CondicionIva del usuario
            $condicionIva = $this->getUserCondicionIva($userId, $country);
            
            // Obtener configuración por defecto del plan
            $defaultConfiguration = $this->getDefaultConfiguration($planId, $country, $condicionIva);
            
            // Obtener canSaveConfiguration del plan desde MongoDB
            $canSaveConfig = false;
            if ($planId !== null) {
                try {
                    $planConfig = PlanConfiguration::forCountry($country)
                        ->where('planId', $planId)
                        ->first();
                    
                    if ($planConfig && isset($planConfig->canSaveConfiguration)) {
                        $canSaveConfig = (bool) $planConfig->canSaveConfiguration;
                    } else {
                        // Fallback: si no existe en MongoDB, usar validación hardcodeada
                        $canSaveConfig = $this->canSaveConfiguration($planId);
                    }
                } catch (\Exception $e) {
                    $canSaveConfig = $this->canSaveConfiguration($planId);
                }
            }
            
            if (!$configuration) {
                // Crear nueva configuración
                $collectionName = 'users-' . strtolower($country);
                $configuration = new DashboardConfiguration();
                $configuration->setTable($collectionName);
                $configuration->userId = $userId;
                if ($parentId !== null) {
                    $configuration->parentId = $parentId;
                }
        }

            // Actualizar configuración, planId y canSaveConfiguration
            if ($planId !== null) {
                $configuration->planId = $planId;
            }
            $configuration->canSaveConfiguration = $canSaveConfig;
            $configuration->configuration = $defaultConfiguration;
            $configuration->save();
                }
                
        // Procesar configuración para la respuesta (siempre se procesa igual)
        $processedConfiguration = $this->processConfigurationForResponse($configuration->configuration ?? []);
        $processedConfiguration = $this->sortWidgetsByPlanRestriction($processedConfiguration);
        
        $responseData = [
            'configuration' => $processedConfiguration
        ];
        
        if (isset($configuration->parentId) && $configuration->parentId !== null) {
            $responseData['parentId'] = $configuration->parentId;
        }
        
        // Agregar canSaveConfiguration desde la configuración guardada
        if (isset($configuration->canSaveConfiguration)) {
            $responseData['canSaveConfiguration'] = (bool) $configuration->canSaveConfiguration;
        }
        
        return response()->json($responseData, 200);
    }

    /**
     * Guarda o actualiza la configuración del dashboard para un usuario
     *
     * @param DashboardConfigurationRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveConfiguration(DashboardConfigurationRequest $request) {
        try {
            $jwtService = $this->mockJwtService();
            $jwtDecode = $jwtService->decode($request->header('Authorization'));

            $userId = (int) $jwtDecode->userId;
            $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
            $country = $jwtDecode->country ?? 'ar'; // Por defecto 'ar' si no viene en el JWT
            $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;

        // Obtener configuración del plan desde MongoDB para validaciones
        $planConfig = null;
        if ($planId !== null) {
            try {
                $planConfig = PlanConfiguration::forCountry($country)
                    ->where('planId', $planId)
                    ->first();
            } catch (\Exception $e) {
                \Log::warning('Error al obtener configuración del plan para validación', [
                    'planId' => $planId,
                    'country' => $country,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Validar que el plan puede guardar configuración (desde MongoDB)
        $canSaveConfig = false;
        if ($planConfig && isset($planConfig->canSaveConfiguration)) {
            $canSaveConfig = (bool) $planConfig->canSaveConfiguration;
        } else {
            // Fallback: si no existe en MongoDB, usar validación hardcodeada
            $canSaveConfig = $this->canSaveConfiguration($planId);
        }

        if ($planId === null || !$canSaveConfig) {
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_NOT_ALLOWED');
        }

        // Verificar si se debe resetear la configuración
        $resetDashboard = $request->input('resetDashboard', false);
        if ($resetDashboard === true || $resetDashboard === '1' || $resetDashboard === 1) {
            // Si resetDashboard es true, usar la configuración por defecto del plan
            $configurationData = $this->getDefaultConfiguration($planId, $country);
        } else {
            // Crear un mapa de widgets del plan para validaciones rápidas
            $planWidgetsMap = [];
            if ($planConfig && isset($planConfig->widgets) && is_array($planConfig->widgets)) {
                foreach ($planConfig->widgets as $planWidget) {
                    $planWidgetsMap[$planWidget['widgetName'] ?? ''] = $planWidget;
                }
            }

            // Preparar los datos de configuración manteniendo el orden y validar según plan
            $configurationData = [];
            foreach ($request->input('configuration', []) as $widget) {
                $widgetName = $widget['widgetName'] ?? '';
                
                // Validar si el widget está restringido para este plan (desde MongoDB)
                $planWidget = $planWidgetsMap[$widgetName] ?? null;
                $isRestricted = $planWidget && isset($planWidget['planRestricted']) && $planWidget['planRestricted'] === true;
                
                $widgetData = [
                    'widgetName' => $widgetName
                ];
                
                // Agregar filters solo si existen y no están vacíos
                if (isset($widget['filters']) && is_array($widget['filters']) && !empty($widget['filters'])) {
                    $widgetData['filters'] = $widget['filters'];
                }
                
                // Agregar grid solo si existe y tiene las propiedades necesarias
                if (isset($widget['grid']) && is_array($widget['grid']) && !empty($widget['grid'])) {
                    $gridData = [];
                    if (isset($widget['grid']['row'])) {
                        $gridData['row'] = (int) $widget['grid']['row'];
                    }
                    if (isset($widget['grid']['col'])) {
                        $gridData['col'] = (int) $widget['grid']['col'];
                    }
                    if (isset($widget['grid']['colSpan'])) {
                        $gridData['colSpan'] = (int) $widget['grid']['colSpan'];
                    }
                    if (isset($widget['grid']['rowSpan'])) {
                        $gridData['rowSpan'] = (int) $widget['grid']['rowSpan'];
                    }
                    
                    if (!empty($gridData)) {
                        $widgetData['grid'] = $gridData;
                    }
                }
                
                // Agregar planRestricted desde el request o desde el plan (no puede ser modificado por el usuario)
                $widgetData['planRestricted'] = isset($widget['planRestricted']) ? (bool) $widget['planRestricted'] : ($planWidget['planRestricted'] ?? false);
                
                // Agregar isVisible: si planRestricted es true, forzar isVisible a false
                // Si planRestricted es false, permitir que venga del request o del plan
                if ($widgetData['planRestricted'] === true) {
                    // Si está restringido, isVisible siempre debe ser false
                    $widgetData['isVisible'] = false;
                } else {
                    // Si no está restringido, permitir que venga del request o del plan
                    $widgetData['isVisible'] = isset($widget['isVisible']) ? (bool) $widget['isVisible'] : ($planWidget['isVisible'] ?? false);
                }
                
                $configurationData[] = $widgetData;
            }
        }

        // Buscar configuración existente usando colección dinámica
        $collectionName = 'users-' . strtolower($country);
        $query = DashboardConfiguration::forCountry($country);
        $existingConfig = $query->where('userId', $userId)->first();

        if ($existingConfig) {
            // Asegurar que el modelo recuperado tiene la colección correcta antes de guardar
            $existingConfig->setTable($collectionName);
            
            // Actualizar configuración existente (sin guardar country)
            if ($parentId !== null) {
                $existingConfig->parentId = $parentId;
            } else {
                // Si no tiene parentId, eliminarlo del documento si existe
                if (isset($existingConfig->parentId)) {
                    $existingConfig->unset('parentId');
                }
            }
            $existingConfig->configuration = $configurationData;
            // Actualizar canSaveConfiguration desde el plan
            $existingConfig->canSaveConfiguration = $canSaveConfig;
            if ($planId !== null) {
                $existingConfig->planId = $planId;
            }
            
            
            $saved = $existingConfig->save();
        } else {
            // Crear nueva configuración (sin guardar country)
            $dashboardConfig = new DashboardConfiguration();
            $dashboardConfig->setTable($collectionName);
            $dashboardConfig->userId = $userId;
            if ($parentId !== null) {
                $dashboardConfig->parentId = $parentId;
            }
            $dashboardConfig->configuration = $configurationData;
            // Guardar canSaveConfiguration desde el plan
            $dashboardConfig->canSaveConfiguration = $canSaveConfig;
            if ($planId !== null) {
                $dashboardConfig->planId = $planId;
            }
            
            $saved = $dashboardConfig->save();
        }

            if (!$saved) {
                return response()->json(['error' => 'Error saving configuration'], 500);
            }

            // Verificar que el documento se guardó correctamente
            $query = DashboardConfiguration::forCountry($country);
            $savedConfig = $query->where('userId', $userId)->first();

            if (!$savedConfig) {
                return response()->json(['error' => 'Configuration saved but not found'], 500);
            }

            return response(null, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error saving configuration',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Obtiene los canales de ventas para el filtro del dashboard
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSalesChannelFilter(Request $request)
    {
        $clickHouse_service = app(\App\Http\Services\ClickHouseService::class);
        $jwt_service = $this->mockJwtService();
        $jwt_decode = $jwt_service->decode($request->header('Authorization'));

        $channels = $clickHouse_service->getSalesChannelFilter(
            $jwt_decode->userId,
            $jwt_decode->country ?? 'ar'
        );

        return response()->json($channels, 200);
    }

    /**
     * Obtiene la CondicionIva del usuario desde la base de datos
     *
     * @param int $userId
     * @param string $country
     * @return string|null
     */
    private function getUserCondicionIva(int $userId, string $country): ?string
    {
        try {
            $user = Usuario::on($country)->where('IDUsuario', $userId)->first();
            return $user ? $user->CondicionIva : null;
        } catch (\Exception $e) {
            \Log::warning('Error al obtener CondicionIva del usuario', [
                'userId' => $userId,
                'country' => $country,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Retorna la configuración por defecto de widgets según el plan desde MongoDB
     *
     * @param int|null $planId
     * @param string $country
     * @param string|null $condicionIva
     * @return array
     */
    private function getDefaultConfiguration(?int $planId = null, string $country = 'ar', ?string $condicionIva = null)
    {
        // Si no hay planId, retornar configuración vacía
        if ($planId === null) {
            return [];
        }

        // Buscar la configuración del plan en MongoDB
        try {
            $planConfig = PlanConfiguration::forCountry($country)
                ->where('planId', $planId)
                ->first();

            if ($planConfig && isset($planConfig->widgets) && is_array($planConfig->widgets)) {
                // Convertir la configuración de MongoDB al formato esperado
                $widgets = [];
                foreach ($planConfig->widgets as $widget) {
                    $widgetData = [
                        'widgetName' => $widget['widgetName'] ?? '',
                        'isVisible' => $widget['isVisible'] ?? false,
                        'planRestricted' => $widget['planRestricted'] ?? false,
        ];
        
                    // Agregar grid si existe
                    if (isset($widget['grid']) && is_array($widget['grid'])) {
                        $widgetData['grid'] = $widget['grid'];
                }

                    // Agregar filters solo si existen y no están vacíos
                    if (isset($widget['filters']) && is_array($widget['filters']) && !empty($widget['filters'])) {
                        $widgetData['filters'] = $widget['filters'];
                    }

                    // Ajustar vatPosition según CondicionIva
                    if (($widgetData['widgetName'] ?? '') === 'vatPosition') {
                        if ($country === 'ar' && in_array(strtoupper($condicionIva ?? ''), ['MO', 'EX'])) {
                            $widgetData['isVisible'] = false;
                        } elseif (in_array($country, ['cl', 'uy', 'py']) && strtoupper($condicionIva ?? '') === 'PEQUY') {
                            $widgetData['isVisible'] = false;
                        }
                    }

                    // Actualizar grid de unitsSold
                    if (($widgetData['widgetName'] ?? '') === 'unitsSold' && in_array($country, ['cl', 'uy', 'py'])) {
                        $widgetData['grid'] = [
                            'row' => 3,
                            'col' => 8,
                            'colSpan' => 4,
                            'rowSpan' => 1
                        ];
                    }

                    $widgets[] = $widgetData;
                }

                return $widgets;
            }
        } catch (\Exception $e) {
            // Log del error pero continuar con fallback
            \Log::warning('Error al obtener configuración del plan desde MongoDB', [
                'planId' => $planId,
                'country' => $country,
                'error' => $e->getMessage()
            ]);
        }

        // Fallback: retornar configuración vacía si no se encuentra el plan
        // Esto permite que el sistema continúe funcionando aunque no exista el plan en MongoDB
        return [];
    }
    
    /**
     * Procesa la configuración de widgets para la respuesta, removiendo filters vacíos
     *
     * @param array $configuration
     * @return array
     */
    private function processConfigurationForResponse(array $configuration): array
    {
        $processedConfiguration = [];
        
        if (empty($configuration)) {
            return $processedConfiguration;
        }
        
        foreach ($configuration as $widget) {
            $processedWidget = [
                'widgetName' => $widget['widgetName'] ?? ''
            ];
            
            if (isset($widget['grid'])) {
                $processedWidget['grid'] = $widget['grid'];
    }
    
            // Solo incluir filters si existen y no están vacíos
            if (isset($widget['filters']) && is_array($widget['filters']) && !empty($widget['filters'])) {
                $processedWidget['filters'] = $widget['filters'];
    }
    
            // Agregar isVisible y planRestricted
            $processedWidget['isVisible'] = $widget['isVisible'] ?? false;
            $processedWidget['planRestricted'] = $widget['planRestricted'] ?? false;
            
            $processedConfiguration[] = $processedWidget;
        }
        
        return $processedConfiguration;
    }

    /**
     * Reordena los widgets colocando los planRestricted al final
     *
     * @param array $widgets
     * @return array
     */
    private function sortWidgetsByPlanRestriction(array $widgets): array
    {
        if (empty($widgets)) {
            return $widgets;
        }

        $unrestrictedWidgets = [];
        $restrictedWidgets = [];

        foreach ($widgets as $widget) {
            $isRestricted = (bool)($widget['planRestricted'] ?? false);
            if ($isRestricted) {
                $restrictedWidgets[] = $widget;
                continue;
            }

            $unrestrictedWidgets[] = $widget;
        }

        return array_merge($unrestrictedWidgets, $restrictedWidgets);
    }
    
    /**
     * Verifica si el plan puede guardar configuración (solo planes Pro o superiores)
     *
     * @param int|null $planId
     * @return bool
     */
    private function canSaveConfiguration(?int $planId): bool
    {
        if ($planId === null) {
            return false;
        }
        
        return in_array($planId, [
            Plans::Pro->value,         // 4
            Plans::Full->value,         // 5
            Plans::Contadores->value,   // 7
            Plans::Free->value,         // 99
            Plans::ProNew->value,       // 103
            Plans::FullNew->value,      // 104
            Plans::Enterprise->value    // 105
        ]);
    }
    
    private function mockJwtService()
    {
        return new JwtService();
    }
}
