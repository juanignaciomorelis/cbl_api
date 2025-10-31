<?php

namespace App\Http\Services;

use App\Repositories\ClickHouse\ClickHouseRepository;
use App\Repositories\ClickHouse\DashboardRepository;
use App\Http\Services\DashboardService;
use Exception;
use Illuminate\Support\Facades\Log;

// Excepciones
use App\Exceptions\ContabiliumException;
// JWTAuth
use App\Providers\Addons\Facades\JWTAuth;

class ClickHouseService
{

    protected $clickhouseRepository;
    protected $dashboardRepository;
    protected $dashboardService;

    public function __construct(
        ClickHouseRepository $clickhouseRepository,
        DashboardRepository $dashboardRepository,
        DashboardService $dashboardService
    ) {
        $this->clickhouseRepository = $clickhouseRepository;
        $this->dashboardRepository = $dashboardRepository;
        $this->dashboardService = $dashboardService;
    }

    /**
     * Obtener el repositorio de ClickHouse para operaciones avanzadas
     *
     * @return ClickHouseRepository
     */
    public function getRepository(): ClickHouseRepository
    {
        return $this->clickhouseRepository;
    }

    /**
     * Obtener el repositorio de dashboard
     *
     * @return DashboardRepository
     */
    public function getDashboardRepository(): DashboardRepository
    {
        return $this->dashboardRepository;
    }

    /**
     * Obtener posición de IVA (con detección de país)
     *
     * @param int $userId
     * @param bool $currentMonth
     * @param string $dbCountry
     * @return array
     */
    public function getVatPosition(int $userId, bool $currentMonth, string $dbCountry = 'ar'): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getVatPosition($userId, $currentMonth);
            } else {
                // Usar SQL Server para otros países - usar stored procedure RptIvaPosicion
                try {
                    $result = $this->dashboardService->getVatPositionSql($userId, $currentMonth, $dbCountry);
                } catch (ContabiliumException $e) {
                    throw $e;
                }
            }
            return $result;
        } catch (ContabiliumException $e) {
            // Re-lanzar excepciones específicas de Contabilium
            throw $e;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener última actualización del dashboard por usuario
     *
     * @param int $userId
     * @return array
     */
    public function getLastDashboardUpdate(int $userId): array
    {
        try {
            $result = $this->dashboardRepository->getLastDashboardUpdate($userId);
            return $result;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ventas del mes, mes anterior y año actual (con detección de país)
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string $dbCountry
     * @return array
     */
    public function getSales(int $userId, string $reportCurrency = 'ARS', string $dbCountry = 'ar'): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getSales($userId, $reportCurrency);
            } else {
                // Usar SQL Server para otros países
                $result = $this->dashboardService->getSalesSql($userId, $dbCountry);
            }
            return $result;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener unidades vendidas (con detección de país)
     *
     * @param int $userId
     * @param string $dbCountry
     * @return array
     */
    public function getUnitsSold(int $userId, string $dbCountry = 'ar'): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getUnitsSold($userId);
            } else {
                // Usar SQL Server para otros países
                $result = $this->dashboardService->getUnitsSoldSql($userId, $dbCountry);
            }
            return $result;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ranking de clientes (con detección de país)
     *
     * @param int $userId
     * @param string $startDate
     * @param string $endDate
     * @param int $limit
     * @param string $reportCurrency
     * @param string|null $period
     * @param string $dbCountry
     * @return array
     */
    public function getCustomersRanking(int $userId, string $startDate = '', string $endDate = '', int $limit = 10, string $reportCurrency = 'ARS', ?string $period = null, string $dbCountry = 'ar'): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            // Validar límite
            $limit = min($limit, 100);
            $limit = max($limit, 1);

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getCustomersRanking($userId, $startDate, $endDate, $limit, $reportCurrency);
            } else {
                // Usar SQL Server para otros países
                $result = $this->dashboardService->getCustomersRankingSql($userId, $dbCountry, $limit);
            }
            return $result;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener comparación de ventas vs compras (con detección de país)
     *
     * @param int $userId
     * @param string $reportCurrency
     * @param string $dbCountry
     * @param string $user_type
     * @param bool $is_additional
     * @param int $additional_id
     * @param string|null $period
     * @return array
     */
    public function getSalesVsBuys(int $userId, string $reportCurrency = 'ARS', string $dbCountry = 'ar', string $user_type, bool $is_additional, int $additional_id, ?string $period = null): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getSalesVsBuys($userId, $reportCurrency);
            } else {
                // Usar SQL Server para otros países
                $sqlResult = $this->dashboardService->salesVsBuys($userId, $user_type, $is_additional, $additional_id, $dbCountry);
                
                // Convertir stdClass a array si es necesario
                if (is_object($sqlResult)) {
                    $sqlResult = json_decode(json_encode($sqlResult), true);
                }
                
                // Estandarizar la estructura para que coincida con ClickHouse
                $result = $sqlResult;

            }
            return $result;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener pagos pendientes (con detección de país)
     *
     * @param int $userId
     * @param string $dbCountry
     * @return array
     */
    public function getPendingPayments(int $userId, string $dbCountry = 'ar'): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getPendingPayments($userId);
            } else {
                // Usar SQL Server para otros países
                $sqlResult = $this->dashboardService->getPendingBills($userId, false, 0, 'A', $dbCountry);
                
                // Convertir stdClass a array si es necesario
                if (is_object($sqlResult)) {
                    $sqlResult = json_decode(json_encode($sqlResult), true);
                }
                
                // Estandarizar la estructura para que coincida con ClickHouse
                $result = [
                    'Items' => $sqlResult['Items'] ?? [],
                    'TotalItems' => $sqlResult['TotalItems'] ?? 0
                ];
                
            }
            return $result;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener facturas pendientes (con detección de país)
     *
     * @param int $userId
     * @param string $dbCountry
     * @return array
     */
    public function getPendingBills(int $userId, string $dbCountry, string $user_type, bool $is_additional, int $additional_id): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getPendingBills($userId);
            } else {
                // Usar SQL Server para otros países - usar stored procedure ObtenerPendienteDeCobro
                $result = $this->dashboardService->getPendingPayment($userId, $is_additional, $additional_id, $user_type, $dbCountry);
            }
            return $result;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ventas por canal (datos mockeados)
     *
     * @param int $userId
     * @param string $period
     * @param string $channelsId
     * @param string $dbCountry
     * @return array
     */
    public function getSalesByChannel(int $userId, string $period = 'last3Months', string $channelsId = '', string $dbCountry = 'ar'): array
    {
        try {
            // Datos mockeados
            $mockData = [
                'items' => [
                    [
                        'id' => 1,
                        'type' => 'MercadoLibre',
                        'name' => 'TREKASHOP GRANJA',
                        'total' => 450000.0,
                        'percent' => 45
                    ],
                    [
                        'id' => 3,
                        'type' => 'TiendaNube',
                        'name' => 'TIENDA ONLINE',
                        'total' => 150000.0,
                        'percent' => 15
                    ],
                    [
                        'id' => 4,
                        'type' => 'Facebook',
                        'name' => 'FACEBOOK SHOP',
                        'total' => 80000.0,
                        'percent' => 8
                    ],
                    [
                        'id' => 2,
                        'type' => 'App',
                        'name' => 'Ventas Directas',
                        'total' => 280000.0,
                        'percent' => 28
                    ],
                    [
                        'id' => 5,
                        'type' => '',
                        'name' => 'PDV',
                        'total' => 40000.0,
                        'percent' => 4
                    ]
                ],
                'total' => 1000000.0
            ];

            return $mockData;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener stock mínimo (datos mockeados)
     *
     * @param int $userId
     * @param string $dbCountry
     * @return array
     */
    public function getMinimumStock(int $userId, string $dbCountry = 'ar'): array
    {
        try {
            // Datos mockeados
            $mockData = [
                'totalProducts' => 125,
                'totalCombos' => 42
            ];

            return $mockData;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

}