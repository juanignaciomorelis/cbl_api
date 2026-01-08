<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\DashboardService;
use App\Http\Requests\ReadNotificationRequest;
use App\Http\Requests\ChangeTypeRequest;
use App\Http\Requests\DashboardConfigurationRequest;
use App\Http\Requests\AdditionalUserConfigurationRequest;
use App\Http\Requests\GetAdditionalUserConfigurationRequest;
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

        $userId = (int) $jwtDecode->userId;
        $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
        $country = $jwtDecode->country ?? 'ar';
        $userType = $jwtDecode->user_type ?? null;
        $additionalId = isset($jwtDecode->additional_id) ? (int) $jwtDecode->additional_id : null;

        $model = DashboardConfiguration::forCountry($country);
        
        if (($userType === "A" || $userType === "B" || $userType === "C") && $additionalId !== null ) {
            $configuration = $model->where('userId', $userId)
                ->where('additionalId', $additionalId)
                ->first();
        } else {
            $configuration = $model->where('userId', $userId)
                ->whereNull('additionalId')
                ->first();
        }

        $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;

        $storedPlanId = isset($configuration->planId) ? (int) $configuration->planId : null;
        $planChanged = $planId !== null && $storedPlanId !== null && $planId !== $storedPlanId;

        if (!$configuration || $planChanged) {
            $condicionIva = $this->getUserCondicionIva($userId, $country);
            
            $defaultConfiguration = $this->getDefaultConfiguration($planId, $country, $condicionIva);
            
            $canSaveConfig = false;
            if ($planId !== null) {
                try {
                    $planConfig = PlanConfiguration::forCountry($country)
                        ->where('planId', $planId)
                        ->first();
                    
                    if ($planConfig && isset($planConfig->canSaveConfiguration)) {
                        $canSaveConfig = (bool) $planConfig->canSaveConfiguration;
                    } else {
                        $canSaveConfig = $this->canSaveConfiguration($planId);
                    }
                } catch (\Exception $e) {
                    $canSaveConfig = $this->canSaveConfiguration($planId);
                }
            }
            
            if (!$configuration) {
                $collectionName = 'users-' . strtolower($country);
                $configuration = new DashboardConfiguration();
                $configuration->setTable($collectionName);
                
                if (($userType === "A" || $userType === "B" || $userType === "C") && $additionalId !== null) {
                    $configuration->userId = $userId;
                    $configuration->userType = "A";
                    $configuration->additionalId = $additionalId;
                    $configuration->parentId = $parentId;
                } else {
                    $configuration->userId = $userId;
                    if ($parentId !== null) {
                        $configuration->parentId = $parentId;
                    }
                }
        }

            if ($planId !== null) {
                $configuration->planId = $planId;
            }
            $configuration->canSaveConfiguration = $canSaveConfig;
            $configuration->configuration = $defaultConfiguration;
            $configuration->save();
                }
                
        $processedConfiguration = $this->processConfigurationForResponse($configuration->configuration ?? []);
        $processedConfiguration = $this->sortWidgetsByPlanRestriction($processedConfiguration);
        
        $responseData = [
            'configuration' => $processedConfiguration
        ];
        
        if (isset($configuration->parentId) && $configuration->parentId !== null) {
            $responseData['parentId'] = $configuration->parentId;
        }
        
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
            $country = $jwtDecode->country ?? 'ar';
            $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;
            $userType = $jwtDecode->user_type ?? null;
            $additionalId = isset($jwtDecode->additional_id) ? (int) $jwtDecode->additional_id : null;

            if ($userType === "B" || $userType === "C") {
                throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_NOT_ALLOWED');
            }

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

        $canSaveConfig = false;
        if ($planConfig && isset($planConfig->canSaveConfiguration)) {
            $canSaveConfig = (bool) $planConfig->canSaveConfiguration;
        } else {
            $canSaveConfig = $this->canSaveConfiguration($planId);
        }

        if ($planId === null || !$canSaveConfig) {
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_NOT_ALLOWED');
        }

        $condicionIva = $this->getUserCondicionIva($userId, $country);
        
        $resetDashboard = $request->input('resetDashboard', false);
        if ($resetDashboard === true || $resetDashboard === '1' || $resetDashboard === 1) {
            $configurationData = $this->getDefaultConfiguration($planId, $country, $condicionIva);
        } else {
            $planWidgetsMap = [];
            if ($planConfig && isset($planConfig->widgets) && is_array($planConfig->widgets)) {
                foreach ($planConfig->widgets as $planWidget) {
                    $planWidgetsMap[$planWidget['widgetName'] ?? ''] = $planWidget;
                }
            }

            $configurationData = [];
            foreach ($request->input('configuration', []) as $widget) {
                $widgetName = $widget['widgetName'] ?? '';
                
                $planWidget = $planWidgetsMap[$widgetName] ?? null;
                $isRestricted = $planWidget && isset($planWidget['planRestricted']) && $planWidget['planRestricted'] === true;
                
                $widgetData = [
                    'widgetName' => $widgetName
                ];
                
                if (isset($widget['filters']) && is_array($widget['filters']) && !empty($widget['filters'])) {
                    $widgetData['filters'] = $widget['filters'];
                }
                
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
                
                $widgetData['planRestricted'] = isset($widget['planRestricted']) ? (bool) $widget['planRestricted'] : ($planWidget['planRestricted'] ?? false);
                
                if ($widgetData['planRestricted'] === true) {
                    $widgetData['isVisible'] = false;
                } else {
                    $widgetData['isVisible'] = isset($widget['isVisible']) ? (bool) $widget['isVisible'] : ($planWidget['isVisible'] ?? false);
                }
                
                $configurationData[] = $widgetData;
            }
        }

        $collectionName = 'users-' . strtolower($country);
        $query = DashboardConfiguration::forCountry($country);
        
        if (($userType === "A" || $userType === "B" || $userType === "C") && $additionalId !== null) {
            $existingConfig = $query->where('userId', $userId)
                ->where('additionalId', $additionalId)
                ->first();
        } else {
            $existingConfig = $query->where('userId', $userId)
                ->whereNull('additionalId')
                ->first();
        }

        if ($existingConfig) {
            $existingConfig->setTable($collectionName);
            
            if (($userType === "A" || $userType === "B" || $userType === "C") && $additionalId !== null) {
                $existingConfig->userId = $userId;
                $existingConfig->userType = "A";
                $existingConfig->additionalId = $additionalId;
                $existingConfig->parentId = $userId;
            } else {
                if ($parentId !== null) {
                    $existingConfig->parentId = $parentId;
                } else {
                    if (isset($existingConfig->parentId)) {
                        $existingConfig->unset('parentId');
                    }
                }
            }
            
            $existingConfig->configuration = $configurationData;
            $existingConfig->canSaveConfiguration = $canSaveConfig;
            if ($planId !== null) {
                $existingConfig->planId = $planId;
            }
            
            $saved = $existingConfig->save();
        } else {
            $dashboardConfig = new DashboardConfiguration();
            $dashboardConfig->setTable($collectionName);
            
            if (($userType === "A" || $userType === "B" || $userType === "C") && $additionalId !== null) {
                $dashboardConfig->userId = $userId;
                $dashboardConfig->userType = "A";
                $dashboardConfig->additionalId = $additionalId;
                $dashboardConfig->parentId = $userId;
            } else {
                $dashboardConfig->userId = $userId;
                if ($parentId !== null) {
                    $dashboardConfig->parentId = $parentId;
                }
            }
            
            $dashboardConfig->configuration = $configurationData;
            $dashboardConfig->canSaveConfiguration = $canSaveConfig;
            if ($planId !== null) {
                $dashboardConfig->planId = $planId;
            }
            
            $saved = $dashboardConfig->save();
        }

            if (!$saved) {
                return response()->json(['error' => 'Error saving configuration'], 500);
            }

            $query = DashboardConfiguration::forCountry($country);
            
            if (($userType === "A" || $userType === "B" || $userType === "C") && $additionalId !== null) {
                $savedConfig = $query->where('userId', $userId)
                    ->where('additionalId', $additionalId)
                    ->first();
            } else {
                $savedConfig = $query->where('userId', $userId)
                    ->whereNull('additionalId')
                    ->first();
            }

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
        if ($planId === null) {
            return [];
        }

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
        
                    if (isset($widget['grid']) && is_array($widget['grid'])) {
                        $widgetData['grid'] = $widget['grid'];
                }

                    if (isset($widget['filters']) && is_array($widget['filters']) && !empty($widget['filters'])) {
                        $widgetData['filters'] = $widget['filters'];
                    }

                    if (($widgetData['widgetName'] ?? '') === 'vatPosition') {
                        if ($country === 'ar' && in_array(strtoupper($condicionIva ?? ''), ['MO', 'EX'])) {
                            $widgetData['isVisible'] = false;
                        } elseif (in_array($country, ['cl', 'uy', 'py']) && strtoupper($condicionIva ?? '') === 'PEQUY') {
                            $widgetData['isVisible'] = false;
                        }
                    }

                    if (($widgetData['widgetName'] ?? '') === 'customerRanking') {
                        if (
                        in_array(strtoupper($condicionIva ?? ''), ['MO', 'EX', 'PEQUY'])
                        && (
                            $planId == Plans::Basic->value ||
                            $planId == Plans::BasicNew->value ||
                            $planId == Plans::Freemium->value
                            )
                        ) {
                            $widgetData['grid'] = [
                                'row' => 0,
                                'col' => 8,
                                'colSpan' => 4,
                                'rowSpan' => 2
                            ];
                        }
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
    
    /**
     * Obtiene la configuración del dashboard para un usuario adicional
     *
     * @param GetAdditionalUserConfigurationRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAdditionalUserConfiguration(GetAdditionalUserConfigurationRequest $request)
    {
        try {
            $jwtService = $this->mockJwtService();
            $jwtDecode = $jwtService->decode($request->header('Authorization'));

            $country = $jwtDecode->country ?? 'ar';
            $additionalUserId = (int) $request->query('additionalId');

            // Buscar configuración para el usuario adicional
            $query = DashboardConfiguration::forCountry($country);
            $existingConfig = $query->where('userId', $additionalUserId)
                ->where('additionalId', $additionalUserId)
                ->first();

            if (!$existingConfig || !isset($existingConfig->configuration)) {
                return response()->json([], 200);
            }

            // Extraer solo widgetName y enabled de cada widget
            $widgets = [];
            $configuration = $existingConfig->configuration ?? [];
            
            foreach ($configuration as $widget) {
                $widgets[] = [
                    'widgetName' => $widget['widgetName'] ?? '',
                    'enabled' => isset($widget['enabled']) ? (bool) $widget['enabled'] : true
                ];
            }

            return response()->json($widgets, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error getting additional user configuration',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Guarda o actualiza la configuración del dashboard para un usuario adicional
     *
     * @param AdditionalUserConfigurationRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveAdditionalUserConfiguration(AdditionalUserConfigurationRequest $request)
    {
        try {
            $jwtService = $this->mockJwtService();
            $jwtDecode = $jwtService->decode($request->header('Authorization'));

            // Datos del usuario padre del token
            $userId = (int) $jwtDecode->userId;
            $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
            $country = $jwtDecode->country ?? 'ar';
            $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;

            // Datos del usuario adicional (vienen del request validado)
            $additionalUserId = (int) $request->input('additionalId');
            $userType = $request->input('userType'); // B o C
            
            // La configuración viene del request validado
            $widgetsConfiguration = $request->input('configuration', []);

            // Buscar si existe configuración para el usuario adicional
            $collectionName = 'users-' . strtolower($country);
            $query = DashboardConfiguration::forCountry($country);
            $existingConfig = $query->where('userId', $userId)
                ->where('additionalId', $additionalUserId)
                ->first();

            if ($existingConfig) {
                // Si existe, actualizar solo el campo enabled de cada widget
                $existingConfig->setTable($collectionName);
                
                $configuration = $existingConfig->configuration ?? [];
                
                // Obtener configuración del plan para validar planRestricted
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

                // Crear mapa de widgets del plan con planRestricted
                $planWidgetsMap = [];
                if ($planConfig && isset($planConfig->widgets) && is_array($planConfig->widgets)) {
                    foreach ($planConfig->widgets as $planWidget) {
                        $widgetName = $planWidget['widgetName'] ?? '';
                        $planRestricted = (bool) ($planWidget['planRestricted'] ?? false);
                        $planWidgetsMap[$widgetName] = $planRestricted;
                    }
                }
                
                // Crear un mapa de widgets por nombre para actualización rápida
                $widgetsMap = [];
                foreach ($widgetsConfiguration as $widgetConfig) {
                    $widgetName = $widgetConfig['widgetName'] ?? '';
                    $enabled = (bool) ($widgetConfig['enabled'] ?? false);
                    
                    // Validar que no se intente habilitar un widget con planRestricted
                    if ($enabled && isset($planWidgetsMap[$widgetName]) && $planWidgetsMap[$widgetName]) {
                        return response()->json([
                            'error' => "Widget '{$widgetName}' cannot be enabled because it is restricted by the plan"
                        ], 400);
                    }
                    
                    $widgetsMap[$widgetName] = $enabled;
                }

                // Actualizar el campo enabled en cada widget de la configuración existente
                foreach ($configuration as &$widget) {
                    $widgetName = $widget['widgetName'] ?? '';
                    if (isset($widgetsMap[$widgetName])) {
                        // Validar nuevamente antes de actualizar
                        if ($widgetsMap[$widgetName] && isset($planWidgetsMap[$widgetName]) && $planWidgetsMap[$widgetName]) {
                            return response()->json([
                                'error' => "Widget '{$widgetName}' cannot be enabled because it is restricted by the plan"
                            ], 400);
                        }
                        $widget['enabled'] = $widgetsMap[$widgetName];
                        // Si enabled es false, también establecer isVisible en false
                        if (!$widget['enabled']) {
                            $widget['isVisible'] = false;
                        }
                    }
                }
                unset($widget);

                // Reorganizar la grilla si es necesario
                $configuration = $this->reorganizeGridIfNeeded($configuration);

                $existingConfig->configuration = $configuration;
                $saved = $existingConfig->save();

                if (!$saved) {
                    return response()->json(['error' => 'Error updating configuration'], 500);
                }

                return response(null, 200);
            } else {
                // Si no existe, crear un nuevo registro basado en el plan del usuario padre
                if ($planId === null) {
                    return response()->json([
                        'error' => 'Parent user plan not found'
                    ], 400);
                }

                // Obtener configuración por defecto del plan del padre
                $condicionIva = $this->getUserCondicionIva($userId, $country);
                $defaultConfiguration = $this->getDefaultConfiguration($planId, $country, $condicionIva);

                // Obtener canSaveConfiguration del plan
                $canSaveConfig = false;
                try {
                    $planConfig = PlanConfiguration::forCountry($country)
                        ->where('planId', $planId)
                        ->first();
                    
                    if ($planConfig && isset($planConfig->canSaveConfiguration)) {
                        $canSaveConfig = (bool) $planConfig->canSaveConfiguration;
                    } else {
                        $canSaveConfig = $this->canSaveConfiguration($planId);
                    }
                } catch (\Exception $e) {
                    $canSaveConfig = $this->canSaveConfiguration($planId);
                }

                // Crear mapa de widgets con enabled del request
                $widgetsMap = [];
                foreach ($widgetsConfiguration as $widgetConfig) {
                    $widgetName = $widgetConfig['widgetName'] ?? '';
                    $enabled = (bool) ($widgetConfig['enabled'] ?? false);
                    
                    // Validar que no se intente habilitar un widget con planRestricted
                    $widgetPlanData = null;
                    foreach ($defaultConfiguration as $defaultWidget) {
                        if (($defaultWidget['widgetName'] ?? '') === $widgetName) {
                            $widgetPlanData = $defaultWidget;
                            break;
                        }
                    }
                    
                    if ($enabled && isset($widgetPlanData['planRestricted']) && $widgetPlanData['planRestricted']) {
                        return response()->json([
                            'error' => "Widget '{$widgetName}' cannot be enabled because it is restricted by the plan"
                        ], 400);
                    }
                    
                    $widgetsMap[$widgetName] = $enabled;
                }

                // Aplicar enabled a cada widget de la configuración por defecto
                foreach ($defaultConfiguration as &$widget) {
                    $widgetName = $widget['widgetName'] ?? '';
                    if (isset($widgetsMap[$widgetName])) {
                        // Validar nuevamente antes de aplicar
                        if ($widgetsMap[$widgetName] && isset($widget['planRestricted']) && $widget['planRestricted']) {
                            return response()->json([
                                'error' => "Widget '{$widgetName}' cannot be enabled because it is restricted by the plan"
                            ], 400);
                        }
                        $widget['enabled'] = $widgetsMap[$widgetName];
                        // Si enabled es false, también establecer isVisible en false
                        if (!$widget['enabled']) {
                            $widget['isVisible'] = false;
                        }
                    } else {
                        // Si no se especifica, por defecto true (solo si no está restringido)
                        if (!isset($widget['planRestricted']) || !$widget['planRestricted']) {
                            $widget['enabled'] = true;
                        } else {
                            $widget['enabled'] = false;
                            // Si enabled es false, también establecer isVisible en false
                            $widget['isVisible'] = false;
                        }
                    }
                }
                unset($widget);

                // Reorganizar la grilla si es necesario
                $defaultConfiguration = $this->reorganizeGridIfNeeded($defaultConfiguration);

                // Crear nuevo registro
                $dashboardConfig = new DashboardConfiguration();
                $dashboardConfig->setTable($collectionName);
                $dashboardConfig->userId = $userId;
                $dashboardConfig->planId = $planId;
                $dashboardConfig->parentId = $parentId;
                $dashboardConfig->additionalId = $additionalUserId;
                $dashboardConfig->canSaveConfiguration = $canSaveConfig;
                $dashboardConfig->userType = $userType;
                $dashboardConfig->configuration = $defaultConfiguration;
                
                $saved = $dashboardConfig->save();

                if (!$saved) {
                    return response()->json(['error' => 'Error creating configuration'], 500);
                }

                return response(null, 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error saving additional user configuration',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Analiza si la grilla necesita reorganización y la reorganiza si es necesario
     *
     * @param array $configuration
     * @return array
     */
    private function reorganizeGridIfNeeded(array $configuration): array
    {
        // Separar widgets enabled y disabled
        $enabledWidgets = [];
        $disabledWidgets = [];

        foreach ($configuration as $widget) {
            $isEnabled = (bool) ($widget['enabled'] ?? false);
            if ($isEnabled) {
                $enabledWidgets[] = $widget;
            } else {
                $disabledWidgets[] = $widget;
            }
        }

        // Si no hay widgets enabled, no hay nada que reorganizar
        if (empty($enabledWidgets)) {
            return $configuration;
        }

        // Analizar si la grilla actual está bien organizada
        if ($this->isGridWellOrganized($enabledWidgets)) {
            return $configuration;
        }

        // Reorganizar los widgets enabled
        $reorganizedEnabled = $this->reorganizeGrid($enabledWidgets);

        // Combinar widgets reorganizados con disabled (disabled mantienen su posición o null)
        return array_merge($reorganizedEnabled, $disabledWidgets);
    }

    /**
     * Verifica si la grilla está bien organizada (sin solapamientos y sin espacios grandes vacíos)
     *
     * @param array $widgets
     * @return bool
     */
    private function isGridWellOrganized(array $widgets): bool
    {
        $grid = [];
        $maxRow = 0;

        // Verificar solapamientos
        foreach ($widgets as $widget) {
            $gridData = $widget['grid'] ?? null;
            
            if (!$gridData || !isset($gridData['row']) || !isset($gridData['col'])) {
                // Si un widget enabled no tiene posición, necesita reorganización
                return false;
            }

            $row = (int) $gridData['row'];
            $col = (int) $gridData['col'];
            $colSpan = (int) ($gridData['colSpan'] ?? 4);
            $rowSpan = (int) ($gridData['rowSpan'] ?? 1);

            $maxRow = max($maxRow, $row + $rowSpan - 1);

            // Verificar solapamientos
            for ($r = $row; $r < $row + $rowSpan; $r++) {
                for ($c = $col; $c < $col + $colSpan; $c++) {
                    $key = "{$r}_{$c}";
                    if (isset($grid[$key])) {
                        // Hay solapamiento
                        return false;
                    }
                    $grid[$key] = true;
                }
            }
        }

        // Verificar si hay espacios vacíos entre bloques (incluso un solo espacio)
        if ($maxRow > 0) {
            for ($r = 0; $r <= $maxRow; $r++) {
                $foundOccupied = false;
                $foundEmptyAfterOccupied = false;
                
                for ($c = 0; $c < 12; $c++) {
                    $key = "{$r}_{$c}";
                    if (isset($grid[$key])) {
                        // Si encontramos una celda ocupada después de haber encontrado un espacio vacío tras otra ocupada
                        // significa que hay un espacio entre bloques
                        if ($foundOccupied && $foundEmptyAfterOccupied) {
                            return false;
                        }
                        $foundOccupied = true;
                        $foundEmptyAfterOccupied = false;
                    } else {
                        // Si ya encontramos una celda ocupada y ahora hay un espacio vacío
                        if ($foundOccupied) {
                            $foundEmptyAfterOccupied = true;
                        }
                    }
                }
            }
        }

        return true;
    }

    /**
     * Reorganiza los widgets en una grilla armoniosa
     *
     * @param array $widgets
     * @return array
     */
    private function reorganizeGrid(array $widgets): array
    {
        // Ordenar widgets por tamaño (más grandes primero) para mejor distribución
        usort($widgets, function ($a, $b) {
            $aSize = (($a['grid']['colSpan'] ?? 4) * ($a['grid']['rowSpan'] ?? 1));
            $bSize = (($b['grid']['colSpan'] ?? 4) * ($b['grid']['rowSpan'] ?? 1));
            return $bSize <=> $aSize;
        });

        $grid = [];
        $currentRow = 0;
        $maxCols = 12;

        foreach ($widgets as &$widget) {
            $colSpan = (int) ($widget['grid']['colSpan'] ?? 4);
            $rowSpan = (int) ($widget['grid']['rowSpan'] ?? 1);

            // Buscar la primera posición disponible
            $position = $this->findAvailablePosition($grid, $currentRow, $maxCols, $colSpan, $rowSpan);
            
            if ($position) {
                $widget['grid'] = [
                    'row' => $position['row'],
                    'col' => $position['col'],
                    'colSpan' => $colSpan,
                    'rowSpan' => $rowSpan
                ];

                // Marcar las celdas como ocupadas
                for ($r = $position['row']; $r < $position['row'] + $rowSpan; $r++) {
                    for ($c = $position['col']; $c < $position['col'] + $colSpan; $c++) {
                        $grid["{$r}_{$c}"] = true;
                    }
                }

                // Aplicar gravedad vertical para empujar el widget hacia arriba
                $this->applyVerticalGravity($grid, $widget);

                $currentRow = max($currentRow, $widget['grid']['row'] + $rowSpan);
            } else {
                // Si no se encuentra posición, colocar al final
                $widget['grid'] = [
                    'row' => $currentRow,
                    'col' => 0,
                    'colSpan' => $colSpan,
                    'rowSpan' => $rowSpan
                ];

                for ($r = $currentRow; $r < $currentRow + $rowSpan; $r++) {
                    for ($c = 0; $c < $colSpan; $c++) {
                        $grid["{$r}_{$c}"] = true;
                    }
                }

                // Aplicar gravedad vertical para empujar el widget hacia arriba
                $this->applyVerticalGravity($grid, $widget);

                $currentRow = max($currentRow, $widget['grid']['row'] + $rowSpan);
            }
        }
        unset($widget);

        return $widgets;
    }

    /**
     * Aplica gravedad vertical para empujar el widget hacia arriba, eliminando espacios vacíos
     *
     * @param array $grid
     * @param array $widget
     * @return void
     */
    private function applyVerticalGravity(array &$grid, array &$widget)
    {
        if (!isset($widget['grid']['col']) || !isset($widget['grid']['row'])) {
            return;
        }

        $col = (int) $widget['grid']['col'];
        $row = (int) $widget['grid']['row'];
        $colSpan = (int) ($widget['grid']['colSpan'] ?? 4);
        $rowSpan = (int) ($widget['grid']['rowSpan'] ?? 1);

        while ($row > 0) {
            // Verificar si puede subir una fila
            $canMoveUp = true;
            for ($c = $col; $c < $col + $colSpan; $c++) {
                if (isset($grid[($row - 1) . "_{$c}"])) {
                    $canMoveUp = false;
                    break; // bloqueado arriba
                }
            }

            if (!$canMoveUp) {
                return; // No puede subir más
            }

            // Liberar posición actual
            for ($r = $row; $r < $row + $rowSpan; $r++) {
                for ($c = $col; $c < $col + $colSpan; $c++) {
                    unset($grid["{$r}_{$c}"]);
                }
            }

            $row--;

            // Ocupar nueva posición
            for ($r = $row; $r < $row + $rowSpan; $r++) {
                for ($c = $col; $c < $col + $colSpan; $c++) {
                    $grid["{$r}_{$c}"] = true;
                }
            }

            $widget['grid']['row'] = $row;
        }
    }

    /**
     * Encuentra la primera posición disponible en la grilla
     *
     * @param array $grid
     * @param int $startRow
     * @param int $maxCols
     * @param int $colSpan
     * @param int $rowSpan
     * @return array|null
     */
    private function findAvailablePosition(array $grid, int $startRow, int $maxCols, int $colSpan, int $rowSpan): ?array
    {
        $maxRows = 20; // Límite de filas a buscar

        for ($row = $startRow; $row < $maxRows; $row++) {
            for ($col = 0; $col <= $maxCols - $colSpan; $col++) {
                $available = true;

                // Verificar si todas las celdas necesarias están disponibles
                for ($r = $row; $r < $row + $rowSpan; $r++) {
                    for ($c = $col; $c < $col + $colSpan; $c++) {
                        $key = "{$r}_{$c}";
                        if (isset($grid[$key])) {
                            $available = false;
                            break 2;
                        }
                    }
                }

                if ($available) {
                    return ['row' => $row, 'col' => $col];
                }
            }
        }

        return null;
    }
    
    private function mockJwtService()
    {
        return new JwtService();
    }
}
