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

        if (!$configuration) {
            // Si no existe, crear configuración inicial por defecto según el plan
            $defaultConfiguration = $this->getDefaultConfiguration($planId);
            
            // Crear nueva instancia del modelo con la colección correcta
            $collectionName = 'users-' . strtolower($country);
            $dashboardConfig = new DashboardConfiguration();
            $dashboardConfig->setTable($collectionName);
            $dashboardConfig->userId = $userId;
            if ($parentId !== null) {
                $dashboardConfig->parentId = $parentId;
            }
            if ($planId !== null) {
                $dashboardConfig->planId = $planId;
            }
            $dashboardConfig->configuration = $defaultConfiguration;
            $dashboardConfig->save();

            // Procesar configuración por defecto para remover filters vacíos e incluir isVisible y planRestricted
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
                
                // Agregar isVisible y planRestricted
                $processedWidget['isVisible'] = isset($widget['isVisible']) ? $widget['isVisible'] : false;
                $processedWidget['planRestricted'] = isset($widget['planRestricted']) ? $widget['planRestricted'] : false;
                
                $processedDefaultConfiguration[] = $processedWidget;
            }
            
            $responseData = [
                'configuration' => $processedDefaultConfiguration
            ];
            
            
            return response()->json($responseData, 200);
        }

        // Validar si el planId del JWT es distinto del guardado en MongoDB
        // Solo reiniciar si existe el registro y el planId es distinto
        $storedPlanId = isset($configuration->planId) ? (int) $configuration->planId : null;
        if ($planId !== null && $storedPlanId !== null && $planId !== $storedPlanId) {
            // Reiniciar la configuración con la configuración del plan correspondiente
            $defaultConfiguration = $this->getDefaultConfiguration($planId);
            
            // Actualizar la configuración y el planId
            $configuration->configuration = $defaultConfiguration;
            $configuration->planId = $planId;
            $configuration->save();
            
            // Procesar configuración por defecto para remover filters vacíos e incluir isVisible y planRestricted
            $processedConfiguration = [];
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
                
                // Agregar isVisible y planRestricted
                $processedWidget['isVisible'] = isset($widget['isVisible']) ? $widget['isVisible'] : false;
                $processedWidget['planRestricted'] = isset($widget['planRestricted']) ? $widget['planRestricted'] : false;
                
                $processedConfiguration[] = $processedWidget;
            }
            
            $responseData = [
                'configuration' => $processedConfiguration
            ];
            
            if (isset($configuration->parentId) && $configuration->parentId !== null) {
                $responseData['parentId'] = $configuration->parentId;
            }
            
            return response()->json($responseData, 200);
        }

        // Procesar configuración para remover filters vacíos e incluir isVisible y planRestricted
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
                
                // Agregar isVisible y planRestricted (si no existen, calcular según plan)
                if (isset($widget['isVisible'])) {
                    $processedWidget['isVisible'] = $widget['isVisible'];
                } else {
                    // Si no existe, calcular según el plan actual
                    $processedWidget['isVisible'] = $this->isWidgetVisible($widget['widgetName'] ?? $widget['widgetKey'] ?? '', $planId);
                }
                
                if (isset($widget['planRestricted'])) {
                    $processedWidget['planRestricted'] = $widget['planRestricted'];
                } else {
                    // Si no existe, calcular según el plan actual
                    $processedWidget['planRestricted'] = $this->isWidgetRestricted($widget['widgetName'] ?? $widget['widgetKey'] ?? '', $planId);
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

            // El middleware 'auth' ya valida el JWT, solo extraemos los datos
            $userId = (int) $jwtDecode->userId;
            $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
            $country = $jwtDecode->country ?? 'ar'; // Por defecto 'ar' si no viene en el JWT
            $planId = isset($jwtDecode->plan_id) ? (int) $jwtDecode->plan_id : null;

        // Validar que solo planes Pro o superiores pueden hacer POST de configuración
        if (!$this->canSaveConfiguration($planId)) {
            throw new ContabiliumException('DASHBOARD_CONFIG_SAVE_NOT_ALLOWED');
        }

        // Preparar los datos de configuración manteniendo el orden y validar según plan
        $configurationData = [];
        foreach ($request->input('configuration', []) as $widget) {
            $widgetName = $widget['widgetName'] ?? '';
            
            // Validar si el widget está restringido para este plan
            if ($this->isWidgetRestrictedForPlan($widgetName, $planId)) {
                // Si está restringido, no permitir que se guarde con isVisible=true
                if (isset($widget['isVisible']) && $widget['isVisible'] === true) {
                    throw new ContabiliumException('DASHBOARD_WIDGET_NOT_ALLOWED');
                }
            }
            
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
            
            // Agregar isVisible y planRestricted
            $widgetData['isVisible'] = isset($widget['isVisible']) ? (bool) $widget['isVisible'] : $this->isWidgetVisible($widgetName, $planId);
            $widgetData['planRestricted'] = isset($widget['planRestricted']) ? (bool) $widget['planRestricted'] : $this->isWidgetRestricted($widgetName, $planId);
            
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
     * Retorna la configuración por defecto de widgets según el plan
     *
     * @param int|null $planId
     * @return array
     */
    private function getDefaultConfiguration(?int $planId = null)
    {
        // Determinar qué widgets están restringidos según el plan
        $restrictedWidgets = $this->getRestrictedWidgetsForPlan($planId);
        
        // Configuración base para todos los widgets
        $allWidgets = [
            [
                'widgetName' => 'getSales',
                'grid' => [
                    'row' => 0,
                    'col' => 0,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ],
                'isVisible' => true,
                'planRestricted' => false
            ],
            [
                'widgetName' => 'pendingBills',
                'grid' => [
                    'row' => null,
                    'col' => null,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ],
                'isVisible' => false,
                'planRestricted' => in_array('pendingBills', $restrictedWidgets)
            ],
            [
                'widgetName' => 'unitsSold',
                'grid' => [
                    'row' => 0,
                    'col' => 4,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ],
                'isVisible' => true,
                'planRestricted' => false
            ],
            [
                'widgetName' => 'salesVsBuys',
                'grid' => [
                    'row' => 1,
                    'col' => 0,
                    'colSpan' => 8,
                    'rowSpan' => 2
                ],
                'filters' => ['period' => 'last6Months'],
                'isVisible' => true,
                'planRestricted' => false
            ],
            [
                'widgetName' => 'customerRanking',
                'grid' => [
                    'row' => 1,
                    'col' => 8,
                    'colSpan' => 4,
                    'rowSpan' => 2
                ],
                'filters' => ['period' => 'lastWeek'],
                'isVisible' => true,
                'planRestricted' => false
            ],
            [
                'widgetName' => 'pendingPayments',
                'grid' => [
                    'row' => null,
                    'col' => null,
                    'colSpan' => 8,
                    'rowSpan' => 2
                ],
                'isVisible' => false,
                'planRestricted' => in_array('pendingPayments', $restrictedWidgets)
            ],
            [
                'widgetName' => 'vatPosition',
                'grid' => [
                    'row' => 0,
                    'col' => 8,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ],
                'filters' => [
                    'currentMonth' => 1
                ],
                'isVisible' => true,
                'planRestricted' => false
            ],
            [
                'widgetName' => 'salesByChannel',
                'grid' => [
                    'row' => null,
                    'col' => null,
                    'colSpan' => 4,
                    'rowSpan' => 2
                ],
                'filters' => [
                    'period' => 'currentMonth',
                    'channels' => [
                        [
                            'id' => 1,
                            'name' => 'Top 5 de ventas',
                            'type' => 'Predeterminado'
                        ]
                    ]
                ],
                'isVisible' => false,
                'planRestricted' => in_array('salesByChannel', $restrictedWidgets)
            ],
            [
                'widgetName' => 'minimumStock',
                'grid' => [
                    'row' => null,
                    'col' => null,
                    'colSpan' => 4,
                    'rowSpan' => 1
                ],
                'isVisible' => false,
                'planRestricted' => in_array('minimumStock', $restrictedWidgets)
            ]
        ];
        
        // Ajustar configuración según el plan
        if ($this->isBasicOrFreemiumPlan($planId)) {
            // Plan basic/freemium: ajustar pendingBills, pendingPayments, unitsSold, vatPosition
            // Layout: getSales (0,0), unitsSold (0,4), vatPosition (0,8)
            foreach ($allWidgets as &$widget) {
                if ($widget['widgetName'] === 'pendingBills') {
                    $widget['grid']['row'] = null;
                    $widget['grid']['col'] = null;
                } elseif ($widget['widgetName'] === 'pendingPayments') {
                    $widget['grid']['row'] = null;
                    $widget['grid']['col'] = null;
                } elseif ($widget['widgetName'] === 'unitsSold') {
                    $widget['grid']['row'] = 0;
                    $widget['grid']['col'] = 4;
                } elseif ($widget['widgetName'] === 'vatPosition') {
                    $widget['grid']['row'] = 0;
                    $widget['grid']['col'] = 8;
                }
            }
        } elseif ($this->isStandardPlan($planId)) {
            // Plan standard: ajustar pendingBills, pendingPayments, unitsSold, vatPosition
            // Layout: getSales (0,0), pendingBills (0,4), unitsSold (0,8)
            //         pendingPayments (3,0), vatPosition (3,8)
            foreach ($allWidgets as &$widget) {
                if ($widget['widgetName'] === 'pendingBills') {
                    $widget['grid']['row'] = 0;
                    $widget['grid']['col'] = 4;
                    $widget['isVisible'] = true;
                    $widget['planRestricted'] = false;
                } elseif ($widget['widgetName'] === 'pendingPayments') {
                    $widget['grid']['row'] = 3;
                    $widget['grid']['col'] = 0;
                    $widget['isVisible'] = true;
                    $widget['planRestricted'] = false;
                } elseif ($widget['widgetName'] === 'unitsSold') {
                    // En standard, unitsSold no se muestra, solo getSales y pendingBills en la primera fila
                    $widget['grid']['row'] = null;
                    $widget['grid']['col'] = null;
                } elseif ($widget['widgetName'] === 'vatPosition') {
                    $widget['grid']['row'] = 3;
                    $widget['grid']['col'] = 8;
                }
            }
        } else {
            // Plan pro/full/enterprise: ajustar para mostrar todos excepto salesByChannel y minimumStock
            // Layout similar a standard
            foreach ($allWidgets as &$widget) {
                if ($widget['widgetName'] === 'pendingBills') {
                    $widget['grid']['row'] = 0;
                    $widget['grid']['col'] = 4;
                    $widget['isVisible'] = true;
                    $widget['planRestricted'] = false;
                } elseif ($widget['widgetName'] === 'pendingPayments') {
                    $widget['grid']['row'] = 3;
                    $widget['grid']['col'] = 0;
                    $widget['isVisible'] = true;
                    $widget['planRestricted'] = false;
                } elseif ($widget['widgetName'] === 'unitsSold') {
                    // En pro/full/enterprise, unitsSold no se muestra en el layout por defecto
                    $widget['grid']['row'] = null;
                    $widget['grid']['col'] = null;
                } elseif ($widget['widgetName'] === 'vatPosition') {
                    $widget['grid']['row'] = 3;
                    $widget['grid']['col'] = 8;
                } elseif ($widget['widgetName'] === 'salesByChannel') {
                    // No restringido pero no visible por defecto
                    $widget['isVisible'] = false;
                    $widget['planRestricted'] = false;
                } elseif ($widget['widgetName'] === 'minimumStock') {
                    // No restringido pero no visible por defecto
                    $widget['isVisible'] = false;
                    $widget['planRestricted'] = false;
                }
            }
        }
        
        return $allWidgets;
    }
    
    /**
     * Obtiene la lista de widgets restringidos según el plan
     *
     * @param int|null $planId
     * @return array
     */
    private function getRestrictedWidgetsForPlan(?int $planId): array
    {
        if ($this->isBasicOrFreemiumPlan($planId)) {
            // Plan basic/freemium: no tienen acceso a pendingBills, salesByChannel, minimumStock, pendingPayments
            return ['pendingBills', 'salesByChannel', 'minimumStock', 'pendingPayments'];
        } elseif ($this->isStandardPlan($planId)) {
            // Plan standard: no tienen acceso a salesByChannel, minimumStock
            return ['salesByChannel', 'minimumStock'];
        }
        
        // Plan pro/full/enterprise: no tienen widgets restringidos
        return [];
    }
    
    /**
     * Verifica si el plan es Basic o Freemium
     *
     * @param int|null $planId
     * @return bool
     */
    private function isBasicOrFreemiumPlan(?int $planId): bool
    {
        if ($planId === null) {
            return false;
        }
        
        return in_array($planId, [
            Plans::Freemium->value,   // 100
            Plans::Basic->value,      // 2
            Plans::BasicNew->value     // 101
        ]);
    }
    
    /**
     * Verifica si el plan es Standard
     *
     * @param int|null $planId
     * @return bool
     */
    private function isStandardPlan(?int $planId): bool
    {
        if ($planId === null) {
            return false;
        }
        
        return in_array($planId, [
            Plans::Standard->value,    // 3
            Plans::StandardNew->value  // 102
        ]);
    }
    
    /**
     * Verifica si el plan es Pro, Full o Enterprise
     *
     * @param int|null $planId
     * @return bool
     */
    private function isProFullOrEnterprisePlan(?int $planId): bool
    {
        if ($planId === null) {
            return false;
        }
        
        return in_array($planId, [
            Plans::Pro->value,         // 4
            Plans::Full->value,         // 5
            Plans::Contadores->value,   // 7
            Plans::Free->value,        // 99
            Plans::ProNew->value,      // 103
            Plans::FullNew->value,     // 104
            Plans::Enterprise->value    // 105
        ]);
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
     * Verifica si un widget está restringido para el plan
     *
     * @param string $widgetName
     * @param int|null $planId
     * @return bool
     */
    private function isWidgetRestrictedForPlan(string $widgetName, ?int $planId): bool
    {
        $restrictedWidgets = $this->getRestrictedWidgetsForPlan($planId);
        return in_array($widgetName, $restrictedWidgets);
    }
    
    /**
     * Verifica si un widget debe estar visible según el plan
     *
     * @param string $widgetName
     * @param int|null $planId
     * @return bool
     */
    private function isWidgetVisible(string $widgetName, ?int $planId): bool
    {
        // Si está restringido, nunca debe estar visible
        if ($this->isWidgetRestrictedForPlan($widgetName, $planId)) {
            return false;
        }
        
        // Para salesByChannel y minimumStock en planes pro/full/enterprise, no visible por defecto
        if ($this->isProFullOrEnterprisePlan($planId)) {
            if (in_array($widgetName, ['salesByChannel', 'minimumStock'])) {
                return false;
            }
        }
        
        // Por defecto, los widgets no restringidos están visibles
        return true;
    }
    
    /**
     * Verifica si un widget está restringido por plan
     *
     * @param string $widgetName
     * @param int|null $planId
     * @return bool
     */
    private function isWidgetRestricted(string $widgetName, ?int $planId): bool
    {
        return $this->isWidgetRestrictedForPlan($widgetName, $planId);
    }
    
    private function mockJwtService()
    {
        return new JwtService();
    }
}
