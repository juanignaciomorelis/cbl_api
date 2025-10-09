<?php

namespace App\Http\Services;

use App\Repositories\ClickHouse\ClickHouseRepository;
use App\Repositories\ClickHouse\DashboardRepository;
use Exception;
use Illuminate\Support\Facades\Log;

// Excepciones
use App\Exceptions\ContabiliumException;
// JWTAuth
use App\Providers\Addons\Facades\JWTAuth;

class ClickHouseService
{
    const ROL_PROVIDERS_SALES   = 1;
    const ROL_CUSTOMERS_SALES   = 2;
    const ROL_TREASURY          = 3;
    const ROL_REPORTS           = 4;
    const ROL_TOOLS             = 5;
    const ROL_RRHH              = 6;
    const ROL_ACCOUNTING        = 7;
    const ROL_INVENTORIES       = 8;

    protected $clickhouseRepository;
    protected $dashboardRepository;

    public function __construct(
        ClickHouseRepository $clickhouseRepository,
        DashboardRepository $dashboardRepository
    ) {
        $this->clickhouseRepository = $clickhouseRepository;
        $this->dashboardRepository = $dashboardRepository;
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
     * Obtener comparación de ventas vs compras
     *
     * @param int $userId
     * @param string $startDate
     * @param string $endDate
     * @param string $reportCurrency
     * @return array
     */
    public function getSalesVsBuys(int $userId, string $startDate, string $endDate, string $reportCurrency = 'ARS'): array
    {
        try {
            $result = $this->dashboardRepository->getSalesVsBuys($userId, $startDate, $endDate, $reportCurrency);
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo ventas vs compras: ' . $e->getMessage(), [
                'user_id' => $userId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'report_currency' => $reportCurrency
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ranking de clientes
     *
     * @param int $userId
     * @param string $startDate
     * @param string $endDate
     * @param int $limit
     * @param string $reportCurrency
     * @return array
     */
    public function getCustomersRanking(int $userId, string $startDate, string $endDate, int $limit = 10, string $reportCurrency = 'ARS'): array
    {
        try {
            $result = $this->dashboardRepository->getCustomersRanking($userId, $startDate, $endDate, $limit, $reportCurrency);
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo ranking de clientes: ' . $e->getMessage(), [
                'user_id' => $userId,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'limit' => $limit,
                'report_currency' => $reportCurrency
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener pagos pendientes
     *
     * @param int $userId
     * @return array
     */
    public function getPendingPayments(int $userId): array
    {
        try {
            $result = $this->dashboardRepository->getPendingPayments($userId);
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo pagos pendientes: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener posición de IVA
     *
     * @param int $userId
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    public function getVatPosition(int $userId, bool $currentMonth): array
    {
        try {
            $result = $this->dashboardRepository->getVatPosition($userId, $currentMonth);
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo posición de IVA: ' . $e->getMessage(), [
                'user_id' => $userId,
                'current_month' => $currentMonth
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener unidades vendidas
     *
     * @param int $userId
     * @return array
     */
    public function getUnitsSold(int $userId): array
    {
        try {
            $result = $this->dashboardRepository->getUnitsSold($userId);
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo unidades vendidas: ' . $e->getMessage(), [
                'user_id' => $userId
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ventas del mes, mes anterior y año actual
     *
     * @param int $userId
     * @param string $reportCurrency
     * @return array
     */
    public function getSales(int $userId, string $reportCurrency = 'ARS'): array
    {
        try {
            $result = $this->dashboardRepository->getSales($userId, $reportCurrency);
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo ventas: ' . $e->getMessage(), [
                'user_id' => $userId,
                'report_currency' => $reportCurrency
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener facturas pendientes (para dashboard)
     *
     * @param int $userId
     * @return array
     */
    public function getPendingBills(int $userId): array
    {
        try {
            $result = $this->dashboardRepository->getPendingBills($userId);
            return $result;
        } catch (Exception $e) {
            Log::error('Error obteniendo facturas pendientes: ' . $e->getMessage(), [
                'user_id' => $userId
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

}