<?php

namespace App\Http\Services;

use App\Repositories\ClickHouse\ClickHouseRepository;
use App\Repositories\ClickHouse\DashboardRepository;
use Exception;
use Illuminate\Support\Facades\Log;

class ClickHouseService
{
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
     * Verificar la conexión a ClickHouse
     *
     * @return array
     */
    public function checkConnection(): array
    {
        try {
            if (!$this->clickhouseRepository->isConnected()) {
                return [
                    'success' => false,
                    'message' => 'No se pudo conectar a ClickHouse',
                    'data' => null
                ];
            }

            $info = $this->clickhouseRepository->getDatabaseInfo();
            
            return [
                'success' => true,
                'message' => 'Conexión exitosa a ClickHouse',
                'data' => $info
            ];
        } catch (Exception $e) {
            Log::error('Error verificando conexión ClickHouse: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error de conexión: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Obtener facturas pendientes de pago
     *
     * @param int $userId
     * @param int $limit
     * @return array
     */
    public function getPendingBills(int $userId, int $limit = 5): array
    {
        try {
            $pendingBills = $this->dashboardRepository->getPendingBills($userId, $limit);
            $totalCount = $this->dashboardRepository->countPendingBills($userId);
            
            return [
                'success' => true,
                'message' => 'Facturas pendientes obtenidas exitosamente',
                'data' => [
                    'items' => $pendingBills,
                    'total_items' => $totalCount
                ]
            ];
        } catch (Exception $e) {
            Log::error('Error obteniendo facturas pendientes: ' . $e->getMessage(), [
                'user_id' => $userId,
                'limit' => $limit
            ]);
            
            return [
                'success' => false,
                'message' => 'Error obteniendo facturas pendientes: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Ejecutar consulta personalizada
     *
     * @param string $query
     * @param array $bindings
     * @return array
     */
    public function executeCustomQuery(string $query, array $bindings = []): array
    {
        try {
            $result = $this->clickhouseRepository->select($query, $bindings);
            
            return [
                'success' => true,
                'message' => 'Consulta ejecutada exitosamente',
                'data' => $result
            ];
        } catch (Exception $e) {
            Log::error('Error ejecutando consulta personalizada: ' . $e->getMessage(), [
                'query' => $query,
                'bindings' => $bindings
            ]);
            
            return [
                'success' => false,
                'message' => 'Error ejecutando consulta: ' . $e->getMessage(),
                'data' => null
            ];
        }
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
}