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
use App\Http\Helper\DashboardGridHelper;
use App\Models\DashboardConfiguration;
use App\Models\PlanConfiguration;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use App\Enums\Plans;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;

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
        $realParentUserId = null;

        // si es un restringido o personalizado, se busca en mongo por el id del usuario que creo el usuario adicional
        if (($userType === "B" || $userType === "C") && $additionalId !== null ) {
            $realParentUserId = UsuariosAdicionales::on($country)
                ->where('IDUsuarioAdicional', $additionalId)
                ->where('Activo', true)
                ->value('IDUsuario');

            if (!$realParentUserId) {
                throw new ContabiliumException('ADDITIONAL_USER_NOT_BELONGS_TO_PARENT');
            }

            $configuration = $model->where('userId', (int) $realParentUserId)
                ->where('additionalId', (int) $additionalId)
                ->first();
        } else if ($userType === "A" && $additionalId !== null ) {
            // si es un usuario adicional tipo A, se busca en mongo por el id del usuario del token
            $configuration = $model->where('userId', $userId)
                ->where('additionalId', $additionalId)
                ->first();
        } else {
            // si no es un usuario adicional, se busca en mongo por el id del usuario del token
            $configuration = $model->where('userId', $userId)
                ->whereNull('additionalId')
                ->first();
        }

        $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;

        $storedPlanId = isset($configuration->planId) ? (int) $configuration->planId : null;
        $planChanged = $planId !== null && $storedPlanId !== null && $planId !== $storedPlanId;

        if (!$configuration || $planChanged) {
            // Para usuarios adicionales B o C usar CondicionIva del padre (cuenta principal)
            $userIdForCondicionIva = (($userType === "B" || $userType === "C") && $additionalId !== null && $realParentUserId !== null)
                ? (int) $realParentUserId
                : $userId;
            $condicionIva = $this->getUserCondicionIva($userIdForCondicionIva, $country);

            $defaultConfiguration = $this->getDefaultConfiguration($planId, $country, $condicionIva);
            
            // Aplicar enabled según tipo de usuario adicional (solo si es primera vez)
            if (!$configuration && ($userType === "B" || $userType === "C") && $additionalId !== null) {
                $defaultConfiguration = $this->applyEnabledForAdditionalUser($defaultConfiguration, $userType);
              
            }
            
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
                    // Para usuarios tipo B o C, usar el ID del padre real que creo el usuario adicional
                    // Para usuarios tipo A, usar el userId del token
                    $configUserId = ($userType === "B" || $userType === "C") && isset($realParentUserId) 
                        ? (int) $realParentUserId 
                        : $userId;
                    
                    $configuration->userId = $configUserId;
                    $configuration->userType = $userType;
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
                
        $processedConfiguration = $this->processConfigurationForResponse($configuration->configuration ?? [], $userType);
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


        $planConfig = null;
        if ($planId !== null) {
            try {
                $planConfig = PlanConfiguration::forCountry($country)
                    ->where('planId', $planId)
                    ->first();
            } catch (\Exception $e) {
                throw new ContabiliumException('PLAN_CONFIGURATION_NOT_FOUND');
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
        

        // si es un restringido o personalizado, se busca en mongo por el id del usuario que creo el usuario adicional
        if (($userType === "B" || $userType === "C") && $additionalId !== null ) {
            $realParentUserId = UsuariosAdicionales::on($country)
                ->where('IDUsuarioAdicional', $additionalId)
                ->where('Activo', true)
                ->value('IDUsuario');

            if (!$realParentUserId) {
                throw new ContabiliumException('ADDITIONAL_USER_NOT_BELONGS_TO_PARENT');
            }

            $existingConfig = $query->where('userId', (int) $realParentUserId)
                ->where('additionalId', (int) $additionalId)
                ->first();
        } elseif ($userType === "A" && $additionalId !== null) {
            // si es un usuario adicional tipo A, se busca en mongo por el id del usuario del token
            $existingConfig = $query->where('userId', $userId)
                ->where('additionalId', $additionalId)
                ->first();
        } else {
            // si no es un usuario adicional, se busca en mongo por el id del usuario del token
            $existingConfig = $query->where('userId', $userId)
                ->whereNull('additionalId')
                ->first();
        }

        // Para usuarios tipo B o C, preservar el campo enabled de la configuración existente en MongoDB
        if (($userType === "B" || $userType === "C") && $existingConfig && isset($existingConfig->configuration) && is_array($existingConfig->configuration)) {
            $existingEnabledMap = [];
            foreach ($existingConfig->configuration as $existingWidget) {
                $widgetName = $existingWidget['widgetName'] ?? '';
                if (isset($existingWidget['enabled'])) {
                    $existingEnabledMap[$widgetName] = (bool) $existingWidget['enabled'];
                }
            }
            
            // Aplicar el enabled existente de MongoDB a la nueva configuración
            foreach ($configurationData as &$widgetData) {
                $widgetName = $widgetData['widgetName'] ?? '';
                if (isset($existingEnabledMap[$widgetName])) {
                    $widgetData['enabled'] = $existingEnabledMap[$widgetName];
                }
            }
            unset($widgetData);
        }

        if ($existingConfig) {
            $existingConfig->setTable($collectionName);
            
            if (($userType === "A" || $userType === "B" || $userType === "C") && $additionalId !== null) {
                // No cambiar el userId si el documento ya existe, solo actualizar otros campos
                $existingConfig->userType = $userType;
                $existingConfig->additionalId = $additionalId;
                $existingConfig->parentId = $parentId;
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
                // Para usuarios tipo B o C, usar el ID del padre real que creo el usuario adicional
                // Para usuarios tipo A, usar el userId del token
                $configUserId = ($userType === "B" || $userType === "C") && isset($realParentUserId) 
                    ? (int) $realParentUserId 
                    : $userId;
                
                $dashboardConfig->userId = $configUserId;
                $dashboardConfig->userType = $userType;
                $dashboardConfig->additionalId = $additionalId;
                $dashboardConfig->parentId = $parentId;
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
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_ERROR');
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
            throw new ContabiliumException('DASHBOARD_CONFIG_NOT_FOUND');
        }

        return response(null, 200);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_ERROR');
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
     * @param string|null $userType
     * @return array
     */
    private function processConfigurationForResponse(array $configuration, ?string $userType = null): array
    {
        $processedConfiguration = [];
        
        if (empty($configuration)) {
            return $processedConfiguration;
        }
        
        // Si el usuario es tipo B o C, incluir enabled en la respuesta
        $includeEnabled = ($userType === "B" || $userType === "C");
        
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
            
            // Si el usuario es tipo B o C, incluir enabled
            if ($includeEnabled) {
                $processedWidget['enabled'] = $widget['enabled'] ?? false;
            }
            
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
            $additionalUserId = $request->query('additionalId');
            $additionalUserId = $additionalUserId !== null ? (int) $additionalUserId : null;
            $userId = (int) $jwtDecode->userId;
            $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;

            // Buscar configuración para el usuario adicional (solo si se proporciona additionalId)
            $query = DashboardConfiguration::forCountry($country);
            $existingConfig = null;
            
            if ($additionalUserId !== null) {
                $existingConfig = $query->where('userId', $userId)
                    ->where('additionalId', $additionalUserId)
                    ->first();
            }

            $configuration = null;
            
            if ($existingConfig && isset($existingConfig->configuration)) {
                // Usar configuración guardada
                $configuration = $existingConfig->configuration;
            } else {
                // Si no hay configuración guardada, buscar en la configuración del plan
                $condicionIva = $this->getUserCondicionIva($userId, $country);
                $defaultConfiguration = $this->getDefaultConfiguration($planId, $country, $condicionIva);
                $configuration = $defaultConfiguration;
            }

            if (empty($configuration)) {
                return response()->json([], 200);
            }

            // Obtener mapa de widgets restringidos por plan
            $planRestrictedMap = $this->getPlanRestrictedMap($planId, $country);
            
            // Obtener condición IVA para validar vatPosition
            $condicionIva = $this->getUserCondicionIva($userId, $country);

            // Extraer solo widgetName y enabled de cada widget, omitiendo quickAccess y planRestricted
            $widgets = [];
            
            foreach ($configuration as $widget) {
                $widgetName = $widget['widgetName'] ?? '';
                
                // Omitir quickAccess
                if ($widgetName === 'quickAccess') {
                    continue;
                }
                
                // Omitir widgets con planRestricted: true
                $isPlanRestricted = isset($planRestrictedMap[$widgetName]) && $planRestrictedMap[$widgetName] === true;
                if ($isPlanRestricted) {
                    continue;
                }
                
                // Omitir vatPosition según condiciones de país y condición IVA
                if ($widgetName === 'vatPosition') {
                    if ($country === 'ar' && in_array(strtoupper($condicionIva ?? ''), ['MO', 'EX'])) {
                        continue;
                    } elseif (in_array($country, ['cl', 'uy', 'py']) && strtoupper($condicionIva ?? '') === 'PEQUY') {
                        continue;
                    }
                }
                
                $widgets[] = [
                    'widgetName' => $widgetName,
                    'enabled' => isset($widget['enabled']) ? (bool) $widget['enabled'] : true
                ];
            }

            return response()->json($widgets, 200);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_ERROR');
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

            $userId = (int) $jwtDecode->userId;
            $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
            $country = $jwtDecode->country ?? 'ar';
            $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;
            $additionalUserId = (int) $request->input('additionalId');
            $userType = $request->input('userType');
            $widgetsConfiguration = $request->input('configuration', []);

            $collectionName = 'users-' . strtolower($country);
            $query = DashboardConfiguration::forCountry($country);
            $existingConfig = $query->where('userId', $userId)
                ->where('additionalId', $additionalUserId)
                ->first();

            if ($existingConfig) {
                // Obtener canSaveConfiguration de la configuración existente en MongoDB
                $canSaveConfiguration = isset($existingConfig->canSaveConfiguration) 
                    ? (bool) $existingConfig->canSaveConfiguration 
                    : false;
                
                return $this->updateExistingAdditionalUserConfiguration(
                    $existingConfig,
                    $collectionName,
                    $widgetsConfiguration,
                    $planId,
                    $country,
                    $canSaveConfiguration
                );
            } else {
                return $this->createNewAdditionalUserConfiguration(
                    $userId,
                    $parentId,
                    $additionalUserId,
                    $userType,
                    $collectionName,
                    $widgetsConfiguration,
                    $planId,
                    $country
                );
            }
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_ERROR');
        }
    }

    /**
     * Actualiza la configuración existente de un usuario adicional
     *
     * @param DashboardConfiguration $existingConfig
     * @param string $collectionName
     * @param array $widgetsConfiguration
     * @param int|null $planId
     * @param string $country
     * @return \Illuminate\Http\JsonResponse
     */
    private function updateExistingAdditionalUserConfiguration(
        $existingConfig,
        string $collectionName,
        array $widgetsConfiguration,
        ?int $planId,
        string $country,
        bool $canSaveConfiguration
    ) {
        $existingConfig->setTable($collectionName);
        $configuration = $existingConfig->configuration ?? [];
        
        // Si no hay cambios en los estados enabled, retornar sin actualizar la grilla
        if (!$this->hasEnabledChanges($configuration, $widgetsConfiguration)) {
            return response(null, 200);
        }
        
        $planRestrictedMap = $this->getPlanRestrictedMap($planId, $country);
        $widgetsMap = $this->validateAndCreateWidgetsMap($widgetsConfiguration, $planRestrictedMap);
        
        if (is_array($widgetsMap) && isset($widgetsMap['error'])) {
            throw new ContabiliumException('DASHBOARD_WIDGET_NOT_ALLOWED');
        }

        $error = $this->applyEnabledToWidgets($configuration, $widgetsMap, $planRestrictedMap, $canSaveConfiguration);
        
        if ($error !== null) {
            throw new ContabiliumException('DASHBOARD_WIDGET_NOT_ALLOWED');
        }

        $configuration = DashboardGridHelper::generateOptimalGrid($configuration);
        $existingConfig->configuration = $configuration;
        $saved = $existingConfig->save();

        if (!$saved) {
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_ERROR');
        }

        return response(null, 200);
    }

    /**
     * Verifica si hay cambios en los estados enabled de los widgets
     *
     * @param array $existingConfiguration
     * @param array $requestWidgetsConfiguration
     * @return bool
     */
    private function hasEnabledChanges(array $existingConfiguration, array $requestWidgetsConfiguration): bool
    {
        // Crear mapa de enabled de la configuración existente
        $existingEnabledMap = [];
        foreach ($existingConfiguration as $widget) {
            $widgetName = $widget['widgetName'] ?? '';
            if ($widgetName !== '') {
                $existingEnabledMap[$widgetName] = isset($widget['enabled']) ? (bool) $widget['enabled'] : true;
            }
        }
        
        // Crear mapa de enabled del request
        $requestEnabledMap = [];
        foreach ($requestWidgetsConfiguration as $widgetConfig) {
            $widgetName = $widgetConfig['widgetName'] ?? '';
            if ($widgetName !== '') {
                $requestEnabledMap[$widgetName] = isset($widgetConfig['enabled']) ? (bool) $widgetConfig['enabled'] : true;
            }
        }
        
        // Comparar si hay cambios en los estados enabled
        foreach ($requestEnabledMap as $widgetName => $enabled) {
            if (!isset($existingEnabledMap[$widgetName]) || $existingEnabledMap[$widgetName] !== $enabled) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Crea una nueva configuración para un usuario adicional
     *
     * @param int $userId
     * @param int|null $parentId
     * @param int $additionalUserId
     * @param string $userType
     * @param string $collectionName
     * @param array $widgetsConfiguration
     * @param int|null $planId
     * @param string $country
     * @return \Illuminate\Http\JsonResponse
     */
    private function createNewAdditionalUserConfiguration(
        int $userId,
        ?int $parentId,
        int $additionalUserId,
        string $userType,
        string $collectionName,
        array $widgetsConfiguration,
        ?int $planId,
        string $country
    ) {


        $condicionIva = $this->getUserCondicionIva($userId, $country);
        $defaultConfiguration = $this->getDefaultConfiguration($planId, $country, $condicionIva);
        $canSaveConfig = $this->getCanSaveConfiguration($planId, $country);

        $planRestrictedMap = $this->getPlanRestrictedMapFromConfiguration($defaultConfiguration);
        $widgetsMap = $this->validateAndCreateWidgetsMap($widgetsConfiguration, $planRestrictedMap);
        
        if (is_array($widgetsMap) && isset($widgetsMap['error'])) {
            throw new ContabiliumException('DASHBOARD_WIDGET_NOT_ALLOWED');
        }

        $error = $this->applyEnabledToDefaultConfiguration($defaultConfiguration, $widgetsMap);
        
        if ($error !== null) {
            throw new ContabiliumException('DASHBOARD_WIDGET_NOT_ALLOWED');
        }

        $defaultConfiguration = DashboardGridHelper::generateOptimalGrid($defaultConfiguration);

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
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_ERROR');
        }

        return response(null, 200);
    }

    /**
     * Obtiene el mapa de widgets restringidos por el plan desde PlanConfiguration
     *
     * @param int|null $planId
     * @param string $country
     * @return array
     */
    private function getPlanRestrictedMap(?int $planId, string $country): array
    {
        if ($planId === null) {
            return [];
        }

        try {
            $planConfig = PlanConfiguration::forCountry($country)
                ->where('planId', $planId)
                ->first();

            if (!$planConfig || !isset($planConfig->widgets) || !is_array($planConfig->widgets)) {
                return [];
            }

            $planRestrictedMap = [];
            foreach ($planConfig->widgets as $planWidget) {
                $widgetName = $planWidget['widgetName'] ?? '';
                $planRestricted = (bool) ($planWidget['planRestricted'] ?? false);
                $planRestrictedMap[$widgetName] = $planRestricted;
            }

            return $planRestrictedMap;
        } catch (\Exception $e) {
            \Log::warning('Error al obtener configuración del plan para validación', [
                'planId' => $planId,
                'country' => $country,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Obtiene el mapa de widgets restringidos desde la configuración por defecto
     *
     * @param array $defaultConfiguration
     * @return array
     */
    private function getPlanRestrictedMapFromConfiguration(array $defaultConfiguration): array
    {
        $planRestrictedMap = [];
        foreach ($defaultConfiguration as $widget) {
            $widgetName = $widget['widgetName'] ?? '';
            $planRestricted = (bool) ($widget['planRestricted'] ?? false);
            $planRestrictedMap[$widgetName] = $planRestricted;
        }
        return $planRestrictedMap;
    }

    /**
     * Valida y crea el mapa de widgets del request
     *
     * @param array $widgetsConfiguration
     * @param array $planRestrictedMap
     * @return array|array{error: string}
     */
    private function validateAndCreateWidgetsMap(array $widgetsConfiguration, array $planRestrictedMap)
    {
        $widgetsMap = [];
        
        foreach ($widgetsConfiguration as $widgetConfig) {
            $widgetName = $widgetConfig['widgetName'] ?? '';
            $enabled = (bool) ($widgetConfig['enabled'] ?? false);
            
            if ($enabled && isset($planRestrictedMap[$widgetName]) && $planRestrictedMap[$widgetName]) {
                return [
                    'error' => "Widget '{$widgetName}' cannot be enabled because it is restricted by the plan"
                ];
            }
            
            $widgetsMap[$widgetName] = $enabled;
        }

        return $widgetsMap;
    }

    /**
     * Aplica enabled/isVisible a widgets de configuración existente
     *
     * @param array $configuration
     * @param array $widgetsMap
     * @param array $planRestrictedMap
     * @return array{error: string}|null
     */
    private function applyEnabledToWidgets(array &$configuration, array $widgetsMap, array $planRestrictedMap, bool $canSaveConfiguration): ?array
    {
        foreach ($configuration as &$widget) {
            $widgetName = $widget['widgetName'] ?? '';
            if (isset($widgetsMap[$widgetName])) {
                if ($widgetsMap[$widgetName] && isset($planRestrictedMap[$widgetName]) && $planRestrictedMap[$widgetName]) {
                    return [
                        'error' => "Widget '{$widgetName}' cannot be enabled because it is restricted by the plan"
                    ];
                }
                
                $widget['enabled'] = $widgetsMap[$widgetName];
                // Si enabled es false, isVisible debe ser false
                // Si enabled es true, isVisible se mantiene como estaba
                // Si no se puede guardar configuración, y enabled es true, isVisible debe ser true
                if (!$widget['enabled']) {
                    $widget['isVisible'] = false;
                } elseif (!$canSaveConfiguration && $widget['enabled']) {
                    $widget['isVisible'] = true; 
                }
            }
        }
        unset($widget);
        
        return null;
    }

    /**
     * Aplica enabled/isVisible a widgets de configuración por defecto
     *
     * @param array $defaultConfiguration
     * @param array $widgetsMap
     * @return array{error: string}|null
     */
    private function applyEnabledToDefaultConfiguration(array &$defaultConfiguration, array $widgetsMap): ?array
    {
        foreach ($defaultConfiguration as &$widget) {
            $widgetName = $widget['widgetName'] ?? '';
            
            if (isset($widgetsMap[$widgetName])) {
                if ($widgetsMap[$widgetName] && isset($widget['planRestricted']) && $widget['planRestricted']) {
                    return [
                        'error' => "Widget '{$widgetName}' cannot be enabled because it is restricted by the plan"
                    ];
                }
                
                $widget['enabled'] = $widgetsMap[$widgetName];
                // Si enabled es false, isVisible debe ser false
                // Si enabled es true, isVisible se mantiene como estaba
                if (!$widget['enabled']) {
                    $widget['isVisible'] = false;
                }
            } 
        }
        unset($widget);
        
        return null;
    }

    /**
     * Obtiene canSaveConfiguration del plan
     *
     * @param int $planId
     * @param string $country
     * @return bool
     */
    private function getCanSaveConfiguration(int $planId, string $country): bool
    {
        try {
            $planConfig = PlanConfiguration::forCountry($country)
                ->where('planId', $planId)
                ->first();
            
            if ($planConfig && isset($planConfig->canSaveConfiguration)) {
                return (bool) $planConfig->canSaveConfiguration;
            }
        } catch (\Exception $e) {
            // Continuar con el método por defecto
        }
        
        return $this->canSaveConfiguration($planId);
    }

    /**
     * Aplica enabled/isVisible según el tipo de usuario adicional
     *
     * @param array $configuration
     * @param string $userType
     * @return array
     */
    private function applyEnabledForAdditionalUser(array $configuration, string $userType): array
    {
        if ($userType === "C") {
            // Usuarios tipo C: todos los widgets disabled
            foreach ($configuration as &$widget) {
                $widget['enabled'] = false;
                $widget['isVisible'] = false;
            }
            unset($widget);
            return $configuration;
        }

        if ($userType === "B") {
            // Usuarios tipo B: verificar roles
            $widgetRolesMap = $this->getWidgetRolesMap();
            
            foreach ($configuration as &$widget) {
                $widgetName = $widget['widgetName'] ?? '';
                $requiredRoles = $widgetRolesMap[$widgetName] ?? [];
                $widgetIsVisible = $widget['isVisible'] ?? false;
                
                if (empty($requiredRoles)) {
                    // Si no tiene roles definidos, disabled por defecto
                    $widget['enabled'] = false;
                    $widget['isVisible'] = false;
                } else {
                    // Verificar si el usuario tiene al menos uno de los roles requeridos
                    $hasAccess = $this->userHasAnyRole($requiredRoles);
                    $widget['enabled'] = $hasAccess;
                    $widget['isVisible'] = $hasAccess && $widgetIsVisible;
                }
            }
            unset($widget);

            $organizedConfiguration = DashboardGridHelper::generateOptimalGrid($configuration);
            return $organizedConfiguration;
        }

        $organizedConfiguration = DashboardGridHelper::generateOptimalGrid($configuration);

        return $organizedConfiguration;
    }

    /**
     * Obtiene el mapa de widgets y sus roles requeridos
     *
     * @return array
     */
    private function getWidgetRolesMap(): array
    {
        // Constantes de roles desde DashboardService
        $ROL_PROVIDERS_SALES = 1;
        $ROL_CUSTOMERS_SALES = 2;
        $ROL_REPORTS = 4;
        $ROL_INVENTORIES = 8;
        $ROL_TREASURY = 3;

        return [
            'getSales' => [$ROL_CUSTOMERS_SALES], // Ventas del mes → Rol ventas
            'pendingBills' => [$ROL_CUSTOMERS_SALES], // Pendiente de cobro → Rol ventas
            'unitsSold' => [$ROL_CUSTOMERS_SALES, $ROL_INVENTORIES, $ROL_REPORTS], // Unidades vendidas → Rol ventas, Inventarios y reportes
            'salesVsBuys' => [$ROL_CUSTOMERS_SALES, $ROL_PROVIDERS_SALES, $ROL_REPORTS], // Ventas vs Compras → Rol ventas y compras y reportes
            'customerRanking' => [$ROL_REPORTS, $ROL_CUSTOMERS_SALES], // Ranking de clientes → Reportes y ventas
            'pendingPayments' => [$ROL_CUSTOMERS_SALES, $ROL_PROVIDERS_SALES, $ROL_REPORTS], // Cuentas a pagar → Ventas y Compras y reportes
            'vatPosition' => [$ROL_CUSTOMERS_SALES, $ROL_PROVIDERS_SALES, $ROL_REPORTS], // Posición IVA → Ventas, compras y reportes
            'minimumStock' => [$ROL_CUSTOMERS_SALES, $ROL_INVENTORIES], // Stock mínimo → Ventas, inventarios
            'salesByChannel' => [$ROL_CUSTOMERS_SALES], // Ventas por canal → Ventas
            'boxes' => [$ROL_CUSTOMERS_SALES, $ROL_TREASURY], // Cajas → Ventas y Tesorería
            'quickAccess' => [], // Accesos rápidos → NO tiene acceso (array vacío = siempre false)
        ];
    }

    /**
     * Verifica si el usuario tiene todos los roles requeridos
     *
     * @param array $requiredRoles
     * @return bool
     * @throws ContabiliumException
     */
    private function userHasAnyRole(array $requiredRoles): bool
    {
        if (empty($requiredRoles)) {
            return false;
        }

        try {
            foreach ($requiredRoles as $role) {
                if (!JWTAuth::hasRole([$role])) {
                    return false; // Si falta algún rol, retorna false
                }
            }
            return true; // Tiene todos los roles requeridos
        } catch (\Exception $e) {
            throw new ContabiliumException('USER_NOT_ALLOWED');
        }
    }

    
    private function mockJwtService()
    {
        return new JwtService();
    }
}
