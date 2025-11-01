<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\DashboardService;
use App\Http\Requests\ReadNotificationRequest;
use App\Http\Requests\ChangeTypeRequest;
use App\Http\Requests\DashboardConfigurationRequest;
use App\Models\DashboardConfiguration;
use App\Enums\Plans;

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

        if (!$jwtDecode || !isset($jwtDecode->userId)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $userId = (int) $jwtDecode->userId;
        $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
        $country = $jwtDecode->country ?? null;

        if (!$country) {
            return response()->json(['error' => 'Country not found in JWT'], 400);
        }

        // Usar colección dinámica users-[country]
        $model = DashboardConfiguration::forCountry($country);
        
        // Buscar la configuración por userId (country está implícito en la colección)
        $configuration = $model->where('userId', $userId)->first();

        if (!$configuration) {
            // Si no existe, crear configuración inicial por defecto
            $defaultConfiguration = $this->getDefaultConfiguration();
            
            // Crear nueva instancia del modelo con la colección correcta
            $collectionName = 'users-' . strtolower($country);
            $dashboardConfig = new DashboardConfiguration();
            $dashboardConfig->setTable($collectionName);
            $dashboardConfig->userId = $userId;
            if ($parentId !== null) {
                $dashboardConfig->parentId = $parentId;
            }
            $dashboardConfig->configuration = $defaultConfiguration;
            $dashboardConfig->save();

            // Procesar configuración por defecto para remover filters vacíos
            $processedDefaultConfiguration = [];
            foreach ($defaultConfiguration as $widget) {
                $processedWidget = [
                    'widgetName' => $widget['widgetName']
                ];
                
                if (isset($widget['grid'])) {
                    $processedWidget['grid'] = $widget['grid'];
                }
                
                // Solo incluir filters si existen y no están vacíos
                if (isset($widget['filters']) && is_array($widget['filters']) && !empty($widget['filters'])) {
                    $processedWidget['filters'] = $widget['filters'];
                }
                
                $processedDefaultConfiguration[] = $processedWidget;
            }
            
            $responseData = [
                'configuration' => $processedDefaultConfiguration
            ];
            
            
            return response()->json($responseData, 200);
        }

        // Procesar configuración para remover filters vacíos
        $processedConfiguration = [];
        if (!empty($configuration->configuration)) {
            foreach ($configuration->configuration as $widget) {
                $processedWidget = [
                    'widgetName' => $widget['widgetName'] ?? $widget['widgetKey'] ?? ''
                ];
                
                if (isset($widget['grid'])) {
                    $processedWidget['grid'] = $widget['grid'];
                }
                
                // Solo incluir filters si existen y no están vacíos
                if (isset($widget['filters']) && is_array($widget['filters']) && !empty($widget['filters'])) {
                    $processedWidget['filters'] = $widget['filters'];
                }
                
                $processedConfiguration[] = $processedWidget;
            }
        }
        
        $responseData = [
            'configuration' => $processedConfiguration
        ];
        
        if (isset($configuration->parentId) && $configuration->parentId !== null) {
            $responseData['parentId'] = $configuration->parentId;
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

            if (!$jwtDecode || !isset($jwtDecode->userId)) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

        $userId = (int) $jwtDecode->userId;
        $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
        $country = $jwtDecode->country ?? null;

        // Validar que userId del JWT coincida con el validado
        if (!is_int($userId) || $userId <= 0) {
            return response()->json(['error' => 'Invalid userId'], 400);
        }

        if (!is_string($country) || empty($country)) {
            return response()->json(['error' => 'Country not found in JWT'], 400);
        }

        // Preparar los datos de configuración manteniendo el orden
        $configurationData = [];
        foreach ($request->input('configuration', []) as $widget) {
            $widgetData = [
                'widgetName' => $widget['widgetName']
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
            
            $configurationData[] = $widgetData;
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
                $existingConfig->parentId = null;
            }
            $existingConfig->configuration = $configurationData;
            
            \Log::info('Saving dashboard config - Update', [
                'collection' => $existingConfig->getTable(),
                'userId' => $userId,
                'country' => $country
            ]);
            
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
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode = $jwt_service->decode($request->header('Authorization'));

        $channels = $dashboard_service->getSalesChannelFilter(
            $jwt_decode->userId,
            $jwt_decode->country
        );

        return response()->json($channels, 200);
    }

    /**
     * Retorna la configuración por defecto de widgets
     *
     * @return array
     */
    private function getDefaultConfiguration()
    {
        return [
            [
                'widgetName' => 'getSales',
                'grid' => [
                    'row' => 0,
                    'col' => 0,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ]
            ],
            [
                'widgetName' => 'pendingBills',
                'grid' => [
                    'row' => 0,
                    'col' => 4,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ]
            ],
            [
                'widgetName' => 'unitsSold',
                'grid' => [
                    'row' => 0,
                    'col' => 8,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ]
            ],
            [
                'widgetName' => 'salesVsBuys',
                'grid' => [
                    'row' => 1,
                    'col' => 0,
                    'colSpan' => 8,
                    'rowSpan' => 2
                ],
                'filters' => ['period' => 'last6Months']
            ],
            [
                'widgetName' => 'customerRanking',
                'grid' => [
                    'row' => 1,
                    'col' => 8,
                    'colSpan' => 4,
                    'rowSpan' => 2
                ],
                'filters' => ['period' => 'lastWeek']
            ],
            [
                'widgetName' => 'pendingPayments',
                'grid' => [
                    'row' => 3,
                    'col' => 0,
                    'colSpan' => 8,
                    'rowSpan' => 2
                ]
            ],
            [
                'widgetName' => 'vatPosition',
                'grid' => [
                    'row' => 3,
                    'col' => 8,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ],
                'filters' => [
                    'currentMonth' => 1
                ]
            ]
        ];
    }
    
    private function mockJwtService()
    {
        return new JwtService();
    }
}
