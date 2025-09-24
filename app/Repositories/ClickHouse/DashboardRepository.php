<?php

namespace App\Repositories\ClickHouse;

use Exception;
use Illuminate\Support\Facades\Log;

class DashboardRepository extends ClickHouseRepository
{
    public function __construct($database = null)
    {
        parent::__construct($database);
    }

    /**
     * Obtener facturas pendientes de pago (equivalente a getPendingBills)
     *
     * @param int $userId
     * @param int $limit
     * @return array
     */
    public function getPendingBills(int $userId, int $limit = 5): array
    {
        // Primero verificar si las tablas existen
        try {
            $this->select("SELECT 1 FROM Compras_old LIMIT 1");
        } catch (Exception $e) {
            \Log::error('Tabla Compras_old no existe en ClickHouse', [
                'error' => $e->getMessage(),
                'user_id' => $userId
            ]);
            throw new Exception('Tabla Compras_old no disponible en ClickHouse: ' . $e->getMessage());
        }

        try {
            $this->select("SELECT 1 FROM Personas_old LIMIT 1");
        } catch (Exception $e) {
            \Log::error('Tabla Personas_old no existe en ClickHouse', [
                'error' => $e->getMessage(),
                'user_id' => $userId
            ]);
            throw new Exception('Tabla Personas_old no disponible en ClickHouse: ' . $e->getMessage());
        }

        $query = "
            SELECT 
                c.IDCompra,
                c.Fecha,
                c.Tipo,
                c.NroFactura,
                c.Saldo,
                c.IDPersona,
                p.RazonSocial,
                '' as NombreFantansia
            FROM Compras_old c
            LEFT JOIN Personas_old p ON c.IDPersona = p.IDPersona
            WHERE c.IDUsuario = :user_id 
            AND c.Saldo > 0
            AND c.Tipo NOT IN ('NCA', 'NCB', 'NCC', 'NCM', 'NCE', 'NCT')
            ORDER BY c.Fecha DESC
            LIMIT :limit
        ";

        \Log::info('Ejecutando consulta getPendingBills en ClickHouse', [
            'user_id' => $userId,
            'limit' => $limit,
            'query' => $query
        ]);

        return $this->select($query, [
            'user_id' => $userId,
            'limit' => $limit
        ]);
    }

    /**
     * Contar total de facturas pendientes de pago
     *
     * @param int $userId
     * @return int
     */
    public function countPendingBills(int $userId): int
    {
        $query = "
            SELECT COUNT(*) as total
            FROM Compras_old 
            WHERE IDUsuario = :user_id 
            AND Saldo > 0
            AND Tipo NOT IN ('NCA', 'NCB', 'NCC', 'NCM', 'NCE', 'NCT')
        ";

        $result = $this->select($query, [
            'user_id' => $userId
        ]);

        return $result[0]['total'] ?? 0;
    }
}
