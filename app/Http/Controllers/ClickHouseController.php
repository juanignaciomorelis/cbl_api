<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use ClickHouseDB\Client;
use Exception;

class ClickHouseController extends Controller
{
    private $clickhouse;

    public function __construct()
    {
        try {
            $config = config('database.connections.clickhouse');
            
            $this->clickhouse = new Client([
                'host' => $config['host'],
                'port' => $config['port'],
                'username' => $config['username'],
                'password' => $config['password']
            ]);
            
            // Configurar la base de datos si está especificada
            if (!empty($config['database']) && $config['database'] !== 'default') {
                $this->clickhouse->database($config['database']);
            }
        } catch (Exception $e) {
            // Log del error pero no interrumpir la construcción del controlador
            \Log::error('Error conectando a ClickHouse: ' . $e->getMessage());
        }
    }

    /**
     * Ejemplo básico de consulta a ClickHouse
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function example(Request $request): JsonResponse
    {
        try {
            if (!$this->clickhouse) {
                return response()->json([
                    'error' => 'No se pudo conectar a ClickHouse',
                    'message' => 'Revisa la configuración de conexión'
                ], 500);
            }

            // Consulta de ejemplo - obtener información del sistema
            $query = "SELECT COUNT(1) as total FROM Comprobantes";

            $result = $this->clickhouse->select($query);
            
            return response()->json([
                'success' => true,
                'data' => $result->rows(),
                'query_info' => [
                    'query' => $query,
                    'rows_count' => $result->count(),
                    'execution_time' => $result->statistics()['elapsed'] ?? 'N/A'
                ]
            ]);

        } catch (Exception $e) {
            return response()->json([
                'error' => 'Error ejecutando consulta ClickHouse',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Consulta personalizada con parámetros
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function query(Request $request): JsonResponse
    {
        try {
            if (!$this->clickhouse) {
                return response()->json([
                    'error' => 'No se pudo conectar a ClickHouse',
                    'message' => 'Revisa la configuración de conexión'
                ], 500);
            }

            // Validar que se envió una consulta
            $query = $request->input('query');
            if (empty($query)) {
                return response()->json([
                    'error' => 'Parámetro requerido',
                    'message' => 'Debes enviar el parámetro "query" con la consulta SQL'
                ], 400);
            }

            // Por seguridad, solo permitir consultas SELECT
            if (!preg_match('/^\s*SELECT\s+/i', trim($query))) {
                return response()->json([
                    'error' => 'Consulta no permitida',
                    'message' => 'Solo se permiten consultas SELECT por seguridad'
                ], 400);
            }

            $result = $this->clickhouse->select($query);
            
            return response()->json([
                'success' => true,
                'data' => $result->rows(),
                'query_info' => [
                    'query' => $query,
                    'rows_count' => $result->count(),
                    'execution_time' => $result->statistics()['elapsed'] ?? 'N/A'
                ]
            ]);

        } catch (Exception $e) {
            return response()->json([
                'error' => 'Error ejecutando consulta ClickHouse',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener información de las bases de datos disponibles
     *
     * @return JsonResponse
     */
    public function databases(): JsonResponse
    {
        try {
            if (!$this->clickhouse) {
                return response()->json([
                    'error' => 'No se pudo conectar a ClickHouse',
                    'message' => 'Revisa la configuración de conexión'
                ], 500);
            }

            $result = $this->clickhouse->select("SHOW DATABASES");
            
            return response()->json([
                'success' => true,
                'databases' => array_column($result->rows(), 'name')
            ]);

        } catch (Exception $e) {
            return response()->json([
                'error' => 'Error obteniendo bases de datos',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener información de las tablas de una base de datos
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function tables(Request $request): JsonResponse
    {
        try {
            if (!$this->clickhouse) {
                return response()->json([
                    'error' => 'No se pudo conectar a ClickHouse',
                    'message' => 'Revisa la configuración de conexión'
                ], 500);
            }

            $database = $request->input('database', 'default');
            
            $query = "SELECT 
                        name,
                        engine,
                        total_rows,
                        total_bytes
                      FROM system.tables 
                      WHERE database = '{$database}'
                      ORDER BY name";

            $result = $this->clickhouse->select($query);
            
            return response()->json([
                'success' => true,
                'database' => $database,
                'tables' => $result->rows()
            ]);

        } catch (Exception $e) {
            return response()->json([
                'error' => 'Error obteniendo tablas',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test de conexión a ClickHouse
     *
     * @return JsonResponse
     */
    public function ping(): JsonResponse
    {
        try {
            if (!$this->clickhouse) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo inicializar la conexión a ClickHouse'
                ], 500);
            }

            $result = $this->clickhouse->select("SELECT 1 as ping");
            
            if ($result->count() > 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'Conexión a ClickHouse exitosa',
                    'server_info' => $this->getServerInfo()
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'No se recibió respuesta del servidor ClickHouse'
            ], 500);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener información del servidor ClickHouse
     *
     * @return array
     */
    private function getServerInfo(): array
    {
        try {
            $version = $this->clickhouse->select("SELECT version() as version");
            $uptime = $this->clickhouse->select("SELECT uptime() as uptime");
            
            return [
                'version' => $version->rows()[0]['version'] ?? 'N/A',
                'uptime_seconds' => $uptime->rows()[0]['uptime'] ?? 'N/A'
            ];
        } catch (Exception $e) {
            return ['error' => 'No se pudo obtener información del servidor'];
        }
    }
}
