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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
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
        } catch (ContabiliumException $e) {
            // Permitir que las ContabiliumException se propaguen (especialmente DASHBOARD_NOT_AVAILABLE)
            throw $e;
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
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
        } catch (ContabiliumException $e) {
            // Permitir que las ContabiliumException se propaguen (especialmente DASHBOARD_NOT_AVAILABLE)
            throw $e;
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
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
        } catch (ContabiliumException $e) {
            // Permitir que las ContabiliumException se propaguen (especialmente DASHBOARD_NOT_AVAILABLE)
            throw $e;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Calcular fechas de inicio y fin segun el periodo
     *
     * @param string|null $period
     * @return array
     */
    private function calculateDateRangeForPeriod(?string $period): array
    {
        if (empty($period)) {
            // Por defecto: semana anterior
            $lastMonday = new \DateTime('last week monday');
            $lastSunday = new \DateTime('last week sunday');
            return [
                'start' => $lastMonday->format('Y-m-d 00:00:00'),
                'end' => $lastSunday->format('Y-m-d 23:59:59')
            ];
        }

        switch ($period) {
            case 'lastWeek':
                // Semana anterior cerrada (lunes a domingo)
                $lastMonday = new \DateTime('last week monday');
                $lastSunday = new \DateTime('last week sunday');
                return [
                    'start' => $lastMonday->format('Y-m-d 00:00:00'),
                    'end' => $lastSunday->format('Y-m-d 23:59:59')
                ];

            case 'currentMonth':
                // Todos los dias del mes en curso
                $firstDay = new \DateTime('first day of this month');
                $lastDay = new \DateTime('last day of this month');
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'last3Months':
                // Mes en curso y los 2 anteriores mas (total 3 meses)
                // Ejemplo: si estamos en nov 2025, debe ser: sep 2025, oct 2025, nov 2025
                $now = new \DateTime();
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                // Calcular mes de inicio (2 meses atras)
                $startMonth = $currentMonth - 2;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth));
                $lastDay = new \DateTime('last day of this month');
                
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'last6Months':
                // Mes actual y 5 meses para atras (total 6 meses)
                $now = new \DateTime();
                $currentYear = (int)$now->format('Y');
                $currentMonth = (int)$now->format('m');
                
                // Calcular mes de inicio (5 meses atras)
                $startMonth = $currentMonth - 5;
                $startYear = $currentYear;
                if ($startMonth <= 0) {
                    $startMonth += 12;
                    $startYear -= 1;
                }
                
                $firstDay = new \DateTime(sprintf('%04d-%02d-01', $startYear, $startMonth));
                $lastDay = new \DateTime('last day of this month');
                
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            case 'currentYear':
                // El anio en curso
                $firstDay = new \DateTime('first day of January this year');
                $lastDay = new \DateTime('last day of December this year');
                return [
                    'start' => $firstDay->format('Y-m-d 00:00:00'),
                    'end' => $lastDay->format('Y-m-d 23:59:59')
                ];

            default:
                // Por defecto: semana anterior
                $lastMonday = new \DateTime('last week monday');
                $lastSunday = new \DateTime('last week sunday');
                return [
                    'start' => $lastMonday->format('Y-m-d 00:00:00'),
                    'end' => $lastSunday->format('Y-m-d 23:59:59')
                ];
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            // Validar límite
            $limit = min($limit, 100);
            $limit = max($limit, 1);

            // Calcular fechas segun el periodo (usar lastWeek por defecto para customersRanking)
            $defaultPeriod = !empty($period) ? $period : 'lastWeek';
            $dateRange = $this->calculateDateRangeForPeriod($defaultPeriod);
            $startDate = $dateRange['start'];
            $endDate = $dateRange['end'];

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getCustomersRanking($userId, $startDate, $endDate, $limit, $reportCurrency);
            } else {
                // Usar SQL Server para otros países
                $result = $this->dashboardService->getCustomersRankingSql($userId, $dbCountry, $limit, $defaultPeriod);
            }
            return $result;
        } catch (ContabiliumException $e) {
            // Permitir que las ContabiliumException se propaguen (especialmente DASHBOARD_NOT_AVAILABLE)
            throw $e;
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            // Calcular fechas segun el periodo (usar last6Months por defecto para salesVsBuys)
            $defaultPeriod = !empty($period) ? $period : 'last6Months';
            $dateRange = $this->calculateDateRangeForPeriod($defaultPeriod);
            $startDate = $dateRange['start'];
            $endDate = $dateRange['end'];

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getSalesVsBuys($userId, $reportCurrency, $startDate, $endDate, $defaultPeriod);
            } else {
                // Usar SQL Server para otros países
                $sqlResult = $this->dashboardService->salesVsBuys($userId, $user_type, $is_additional, $additional_id, $dbCountry, $defaultPeriod);
                
                // Convertir stdClass a array si es necesario
                if (is_object($sqlResult)) {
                    $sqlResult = json_decode(json_encode($sqlResult), true);
                }
                
                // Estandarizar la estructura para que coincida con ClickHouse
                $result = $sqlResult;

            }
            return $result;
        } catch (ContabiliumException $e) {
            // Permitir que las ContabiliumException se propaguen (especialmente DASHBOARD_NOT_AVAILABLE)
            throw $e;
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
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
        } catch (ContabiliumException $e) {
            // Permitir que las ContabiliumException se propaguen (especialmente DASHBOARD_NOT_AVAILABLE)
            throw $e;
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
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
        } catch (ContabiliumException $e) {
            // Permitir que las ContabiliumException se propaguen (especialmente DASHBOARD_NOT_AVAILABLE)
            throw $e;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ventas por canal (con detección de país)
     *
     * @param int $userId
     * @param string $period
     * @param string $channelsId
     * @param string $dbCountry
     * @return array
     */
    public function getSalesByChannel(int $userId, string $period = 'currentMonth', string $channelsId = '', string $dbCountry = 'ar'): array
    {
        try {

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getSalesByChannel($userId, $period, $channelsId);
                return $result;
            } else {
                // Usar SQL Server para otros países - usar stored procedure RptVentasPorIntegracionPorFecha
                $result = $this->dashboardService->getSalesByChannelSql($userId, $period, $channelsId, $dbCountry);
                return $result;
            }
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener canales de ventas para el filtro (con detección de país)
     * Para Argentina: integraciones desde ClickHouse, addin PDV desde SQL
     *
     * @param int $userId
     * @param string $dbCountry
     * @return array
     */
    public function getSalesChannelFilter(int $userId, string $dbCountry = 'ar'): array
    {
        try {
            $channels = [];

            // 1. Siempre agregar Mayores ventas
            $channels[] = [
                'id' => 1,
                'name' => 'Predeterminado - Top 5 de ventas',
            ];

            // 2. Obtener integraciones
            if ($dbCountry === 'ar') {
                // Para Argentina: obtener integraciones desde ClickHouse
                $integrations = $this->dashboardRepository->getIntegrationsForFilter($userId);
                $channels = array_merge($channels, $integrations);
            } else {
                // Para otros países: obtener integraciones desde SQL
                $integrations = $this->dashboardService->getIntegrationsForFilter($userId, $dbCountry);
                $channels = array_merge($channels, $integrations);
            }

            // 3. Obtener PDV (Punto de Venta) desde SQL (siempre desde SQL)
            $addinQuery = "
                SELECT TOP 1
                    a.IDAddin AS id,
                    a.Nombre AS name
                FROM Addins a
                INNER JOIN UsuarioAddins ua 
                    ON a.IDAddin = ua.IDAddin
                WHERE 
                    ua.IDUsuario = ?
                    AND a.IDAddin = 23
                    AND ua.FechaHasta > GETDATE()
            ";

            $addin = \DB::connection($dbCountry)->select($addinQuery, [$userId]);

            if (!empty($addin)) {
                $channels[] = [
                    'id' => 3,
                    'name' => 'PDV - Punto de venta'
                ];
            }

            // 4. Siempre agregar App
            $channels[] = [
                'id' => 2,
                'name' => 'App - Web',
            ];

            // 5. Si el total es mayor a 10, agregar "Otros"
            if (count($channels) > 10) {
                $channels[] = [
                    'id' => 3,
                    'name' => 'Otros - Resto de canales',
                ];
            }

            return $channels;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener stock mínimo (con detección de país)
     *
     * @param int $userId
     * @param string $dbCountry
     * @return array
     */
    public function getMinimumStock(int $userId, string $dbCountry = 'ar'): array
    {
        try {

            if ($dbCountry === 'ar') {
                // Usar ClickHouse para Argentina
                $result = $this->dashboardRepository->getMinimumStock($userId);
                return $result;
            } else {
                // Usar SQL Server para otros países
                $result = $this->dashboardService->getMinimumStockSql($userId, $dbCountry);
                return $result;
            }
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

}