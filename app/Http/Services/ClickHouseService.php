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
                Log::warning('País no válido detectado, usando Argentina por defecto', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry
                ]);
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
                    Log::error('DashboardService lanzó excepción específica: ' . $e->getMessage(), [
                        'user_id' => $userId,
                        'current_month' => $currentMonth,
                        'db_country' => $dbCountry,
                        'exception_code' => $e->getCode()
                    ]);
                    throw $e;
                }
            }
            return $result;
        } catch (ContabiliumException $e) {
            // Re-lanzar excepciones específicas de Contabilium
            throw $e;
        } catch (Exception $e) {
            Log::error('Error obteniendo posición de IVA: ' . $e->getMessage(), [
                'user_id' => $userId,
                'current_month' => $currentMonth,
                'db_country' => $dbCountry
            ]);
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
                Log::warning('País no válido detectado, usando Argentina por defecto', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry
                ]);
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
            Log::error('Error obteniendo ventas: ' . $e->getMessage(), [
                'user_id' => $userId,
                'report_currency' => $reportCurrency,
                'db_country' => $dbCountry
            ]);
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
                Log::warning('País no válido detectado, usando Argentina por defecto', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry
                ]);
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
            Log::error('Error obteniendo unidades vendidas: ' . $e->getMessage(), [
                'user_id' => $userId,
                'db_country' => $dbCountry
            ]);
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
     * @param string $dbCountry
     * @return array
     */
    public function getCustomersRanking(int $userId, string $startDate = '', string $endDate = '', int $limit = 10, string $reportCurrency = 'ARS', string $dbCountry = 'ar'): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                Log::warning('País no válido detectado, usando Argentina por defecto', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry
                ]);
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
            Log::error('Error obteniendo ranking de clientes: ' . $e->getMessage(), [
                'user_id' => $userId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'limit' => $limit,
                'report_currency' => $reportCurrency,
                'db_country' => $dbCountry
            ]);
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
     * @return array
     */
    public function getSalesVsBuys(int $userId, string $reportCurrency = 'ARS', string $dbCountry = 'ar', string $user_type, bool $is_additional, int $additional_id): array
    {
        try {
            // Validar país válido
            $validCountries = ['ar', 'mx', 'co', 'cl', 'pe', 'uy'];
            if (!in_array($dbCountry, $validCountries)) {
                Log::warning('País no válido detectado, usando Argentina por defecto', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry
                ]);
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getSalesVsBuys($userId, $reportCurrency);
            } else {
                // Usar SQL Server para otros países
                $sqlResult = $this->dashboardService->salesVsBuys($userId, $user_type, $is_additional, $additional_id, $dbCountry);
                
                Log::info('ClickHouseService - salesVsBuys result (before conversion):', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry,
                    'result' => $sqlResult,
                    'result_type' => gettype($sqlResult)
                ]);
                
                // Convertir stdClass a array si es necesario
                if (is_object($sqlResult)) {
                    $sqlResult = json_decode(json_encode($sqlResult), true);
                }
                
                // Estandarizar la estructura para que coincida con ClickHouse
                $result = $sqlResult;
                
                Log::info('ClickHouseService - salesVsBuys result (after standardization):', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry,
                    'result' => $result,
                    'result_type' => gettype($result)
                ]);
            }
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo comparación ventas vs compras: ' . $e->getMessage(), [
                'user_id' => $userId,
                'report_currency' => $reportCurrency,
                'db_country' => $dbCountry
            ]);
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
                Log::warning('País no válido detectado, usando Argentina por defecto', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry
                ]);
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getPendingPayments($userId);
            } else {
                // Usar SQL Server para otros países
                $sqlResult = $this->dashboardService->getPendingBills($userId, false, 0, 'A', $dbCountry);
                
                Log::info('ClickHouseService - getPendingBills result (before conversion):', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry,
                    'result' => $sqlResult,
                    'result_type' => gettype($sqlResult)
                ]);
                
                // Convertir stdClass a array si es necesario
                if (is_object($sqlResult)) {
                    $sqlResult = json_decode(json_encode($sqlResult), true);
                }
                
                // Estandarizar la estructura para que coincida con ClickHouse
                $result = [
                    'Items' => $sqlResult['Items'] ?? [],
                    'TotalItems' => $sqlResult['TotalItems'] ?? 0
                ];
                
                Log::info('ClickHouseService - getPendingBills result (after standardization):', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry,
                    'result' => $result,
                    'result_type' => gettype($result)
                ]);
            }
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo pagos pendientes: ' . $e->getMessage(), [
                'user_id' => $userId,
                'db_country' => $dbCountry
            ]);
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
                Log::warning('País no válido detectado, usando Argentina por defecto', [
                    'user_id' => $userId,
                    'db_country' => $dbCountry
                ]);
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
            Log::error('Error obteniendo facturas pendientes: ' . $e->getMessage(), [
                'user_id' => $userId,
                'db_country' => $dbCountry
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

}