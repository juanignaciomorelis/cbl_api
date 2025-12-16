<?php

namespace App\Http\Services;

use App\Repositories\ClickHouse\ClickHouseRepository;
use App\Repositories\ClickHouse\DashboardRepository;
use App\Http\Services\DashboardService;
use App\Http\Helper\DashboardDateHelper;
use Exception;
use DateTime;
use DateTimeZone;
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                $result = $this->dashboardRepository->getVatPosition($userId, $currentMonth);
            } else {
                try {
                    $result = $this->dashboardService->getVatPositionSql($userId, $currentMonth, $dbCountry);
                } catch (ContabiliumException $e) {
                    throw $e;
                }
            }
            return $result;
        } catch (ContabiliumException $e) {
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                $result = $this->dashboardRepository->getSales($userId, $reportCurrency);
            } else {
                $result = $this->dashboardService->getSalesSql($userId, $dbCountry);
            }
            return $result;
        } catch (ContabiliumException $e) {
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                $result = $this->dashboardRepository->getUnitsSold($userId);
            } else {
                $result = $this->dashboardService->getUnitsSoldSql($userId, $dbCountry);
            }
            return $result;
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Calcular fechas de inicio y fin segun el periodo
     * Usa DashboardDateHelper para mantener consistencia
     *
     * @param string|null $period
     * @return array
     */
    private function calculateDateRangeForPeriod(?string $period): array
    {
        return DashboardDateHelper::calculateDateRangeForPeriod($period);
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            $limit = min($limit, 100);
            $limit = max($limit, 1);

            $defaultPeriod = !empty($period) ? $period : 'lastWeek';
            $dateRange = $this->calculateDateRangeForPeriod($defaultPeriod);
            $startDate = $dateRange['start'];
            $endDate = $dateRange['end'];

            if ($dbCountry === 'ar') {
                $result = $this->dashboardRepository->getCustomersRanking($userId, $startDate, $endDate, $limit, $reportCurrency);
            } else {
                $result = $this->dashboardService->getCustomersRankingSql($userId, $dbCountry, $limit, $defaultPeriod);
            }
            return $result;
        } catch (ContabiliumException $e) {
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            $defaultPeriod = !empty($period) ? $period : 'last6Months';
            $dateRange = $this->calculateDateRangeForPeriod($defaultPeriod);
            $startDate = $dateRange['start'];
            $endDate = $dateRange['end'];

            if ($dbCountry === 'ar') {
                $result = $this->dashboardRepository->getSalesVsBuys($userId, $reportCurrency, $startDate, $endDate, $defaultPeriod);
            } else {
                $sqlResult = $this->dashboardService->salesVsBuys($userId, $user_type, $is_additional, $additional_id, $dbCountry, $defaultPeriod);
                
                if (is_object($sqlResult)) {
                    $sqlResult = json_decode(json_encode($sqlResult), true);
                }
                
                $result = $sqlResult;

            }
            return $result;
        } catch (ContabiliumException $e) {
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                $result = $this->dashboardRepository->getPendingPayments($userId);
            } else {
                $sqlResult = $this->dashboardService->getPendingBills($userId, false, 0, 'A', $dbCountry);
                
                if (is_object($sqlResult)) {
                    $sqlResult = json_decode(json_encode($sqlResult), true);
                }
                
                $result = [
                    'Items' => $sqlResult['Items'] ?? [],
                    'TotalItems' => $sqlResult['TotalItems'] ?? 0
                ];
                
            }
            return $result;
        } catch (ContabiliumException $e) {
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
            $validCountries = ['ar', 'cl', 'uy', 'py'];
            if (!in_array($dbCountry, $validCountries)) {
                $dbCountry = 'ar';
            }

            if ($dbCountry === 'ar') {
                $result = $this->dashboardRepository->getPendingBills($userId);
            } else {
                $result = $this->dashboardService->getPendingPayment($userId, $is_additional, $additional_id, $user_type, $dbCountry);
            }
            return $result;
        } catch (ContabiliumException $e) {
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
                $result = $this->dashboardRepository->getSalesByChannel($userId, $period, $channelsId);
                return $result;
            } else {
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

            $channels[] = [
                'id' => 1,
                'name' => 'Predeterminado - Top 5 de ventas',
            ];

            $integrations = $this->dashboardService->getIntegrationsForFilter($userId, $dbCountry);
            $channels = array_merge($channels, $integrations);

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

            $channels[] = [
                'id' => 2,
                'name' => 'App - Web',
            ];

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
                $result = $this->dashboardRepository->getMinimumStock($userId);
                return $result;
            } else {
                $result = $this->dashboardService->getMinimumStockSql($userId, $dbCountry);
                return $result;
            }
        } catch (Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

}