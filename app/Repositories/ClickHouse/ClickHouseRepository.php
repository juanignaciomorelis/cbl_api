<?php

namespace App\Repositories\ClickHouse;

use ClickHouseDB\Client;
use Exception;
use Illuminate\Support\Facades\Log;

class ClickHouseRepository
{
    protected $clickhouse;
    protected $database;

    public function __construct($database = null)
    {
        try {
            $config = config('database.connections.clickhouse');
            
            if (!$config) {
                throw new \Exception('ClickHouse configuration not found');
            }
            
            $this->clickhouse = new Client([
                'host' => $config['host'],
                'port' => $config['port'],
                'username' => $config['username'],
                'password' => $config['password'],
                'https' => $config['https'] ?? false,
                'timeout_connect' => $config['timeout_connect'] ?? 5,
                'timeout_query' => $config['timeout_query'] ?? 30,
                'retries' => $config['retries'] ?? 0
            ]);
            
            // Configurar la base de datos si está especificada
            $this->database = $database ?? $config['database'] ?? 'default';
            if ($this->database !== 'default') {
                $this->clickhouse->database($this->database);
            }
        } catch (Exception $e) {
            Log::error('Error conectando a ClickHouse: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Ejecutar una consulta SELECT
     *
     * @param string $query
     * @param array $bindings
     * @return array
     */
    public function select(string $query, array $bindings = []): array
    {
        try {
            $result = $this->clickhouse->select($query, $bindings);
            return $result->rows();
        } catch (Exception $e) {
            Log::error('Error ejecutando consulta ClickHouse: ' . $e->getMessage(), [
                'query' => $query,
                'bindings' => $bindings
            ]);
            throw $e;
        }
    }

    /**
     * Ejecutar una consulta INSERT
     *
     * @param string $table
     * @param array $data
     * @return bool
     */
    public function insert(string $table, array $data): bool
    {
        try {
            $this->clickhouse->insert($table, [$data]);
            return true;
        } catch (Exception $e) {
            Log::error('Error insertando en ClickHouse: ' . $e->getMessage(), [
                'table' => $table,
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Ejecutar múltiples inserciones
     *
     * @param string $table
     * @param array $data
     * @return bool
     */
    public function insertBatch(string $table, array $data): bool
    {
        try {
            $this->clickhouse->insert($table, $data);
            return true;
        } catch (Exception $e) {
            Log::error('Error insertando batch en ClickHouse: ' . $e->getMessage(), [
                'table' => $table,
                'data_count' => count($data)
            ]);
            throw $e;
        }
    }

    /**
     * Ejecutar una consulta DDL (CREATE, DROP, ALTER)
     *
     * @param string $query
     * @return bool
     */
    public function execute(string $query): bool
    {
        try {
            $this->clickhouse->write($query);
            return true;
        } catch (Exception $e) {
            Log::error('Error ejecutando DDL en ClickHouse: ' . $e->getMessage(), [
                'query' => $query
            ]);
            throw $e;
        }
    }

    /**
     * Verificar si la conexión está activa
     *
     * @return bool
     */
    public function isConnected(): bool
    {
        try {
            $this->clickhouse->select('SELECT 1');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Obtener información de la base de datos
     *
     * @return array
     */
    public function getDatabaseInfo(): array
    {
        try {
            $result = $this->clickhouse->select('SELECT version() as version, now() as current_time');
            $rows = $result->rows();
            return $rows[0] ?? [];
        } catch (Exception $e) {
            Log::error('Error obteniendo info de ClickHouse: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener el cliente ClickHouse para operaciones avanzadas
     *
     * @return Client
     */
    public function getClient(): Client
    {
        return $this->clickhouse;
    }
}
