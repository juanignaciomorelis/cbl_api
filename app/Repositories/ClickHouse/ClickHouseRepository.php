<?php

namespace App\Repositories\ClickHouse;

use ClickHouseDB\Client;
use Exception;
use Illuminate\Support\Facades\Log;
use App\Exceptions\ContabiliumException;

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

    /**
     * Verificar si una tabla existe en la base de datos
     *
     * @param string $tableName
     * @return bool
     */
    public function tableExists(string $tableName): bool
    {
        try {
            // Escapar nombres para evitar inyección SQL
            $database = addslashes($this->database);
            $table = addslashes($tableName);
            
            $query = "
                SELECT count() as count
                FROM system.tables
                WHERE database = '$database'
                AND name = '$table'
            ";

            $result = $this->clickhouse->select($query);

            $rows = $result->rows();
            return isset($rows[0]['count']) && $rows[0]['count'] > 0;
        } catch (Exception $e) {
            Log::error('Error verificando existencia de tabla en ClickHouse: ' . $e->getMessage(), [
                'table' => $tableName,
                'database' => $this->database
            ]);
            return false;
        }
    }

    /**
     * Obtener el nombre de tabla a usar (principal, _old, o lanza excepción)
     *
     * @param string $tableName
     * @return string
     * @throws ContabiliumException
     */
    public function getTableName(string $tableName): string
    {
        // Verificar si existe la tabla principal
        if ($this->tableExists($tableName)) {
            return $tableName;
        }

        // Verificar si existe la tabla _old
        $oldTableName = $tableName . '_old';
        if ($this->tableExists($oldTableName)) {
            return $oldTableName;
        }

        // Si ninguna existe, lanzar excepción
        throw new ContabiliumException('DASHBOARD_NOT_AVAILABLE');
    }

    /**
     * Validar múltiples tablas y retornar mapeo de nombres
     *
     * @param array $tableNames
     * @return array Array asociativo ['TablaOriginal' => 'TablaAUsar']
     * @throws ContabiliumException
     */
    public function validateTables(array $tableNames): array
    {
        $tableMap = [];
        
        foreach ($tableNames as $tableName) {
            $tableMap[$tableName] = $this->getTableName($tableName);
        }

        return $tableMap;
    }
}
