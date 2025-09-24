<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Services\ClickHouseService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class ClickHouseController extends Controller
{
    protected $clickHouseService;

    public function __construct(ClickHouseService $clickHouseService)
    {
        $this->clickHouseService = $clickHouseService;
    }

    /**
     * Verificar la conexión a ClickHouse
     *
     * @return JsonResponse
     */
    public function checkConnection(): JsonResponse
    {
        $result = $this->clickHouseService->checkConnection();
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Obtener estadísticas generales de comprobantes
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getComprobantesStats(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $result = $this->clickHouseService->getComprobantesStats(
            $request->user_id,
            $request->start_date,
            $request->end_date
        );
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Obtener datos para dashboard de ventas
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getDashboardVentas(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer',
            'year' => 'required|integer|min:2020|max:2030'
        ]);

        $result = $this->clickHouseService->getDashboardVentas(
            $request->user_id,
            $request->year
        );
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Obtener top clientes y proveedores
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getTopClientesYProveedores(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'limit' => 'integer|min:1|max:100'
        ]);

        $result = $this->clickHouseService->getTopClientesYProveedores(
            $request->user_id,
            $request->start_date,
            $request->end_date,
            $request->limit ?? 10
        );
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Obtener estadísticas de tipos de comprobantes
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getTiposComprobantesStats(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $result = $this->clickHouseService->getTiposComprobantesStats(
            $request->user_id,
            $request->start_date,
            $request->end_date
        );
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Obtener comprobantes con paginación
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getComprobantesPaginated(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'page' => 'integer|min:1',
            'per_page' => 'integer|min:1|max:1000'
        ]);

        $result = $this->clickHouseService->getComprobantesPaginated(
            $request->user_id,
            $request->start_date,
            $request->end_date,
            $request->page ?? 1,
            $request->per_page ?? 100
        );
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Ejecutar consulta personalizada (solo SELECT por seguridad)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function executeCustomQuery(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string',
            'bindings' => 'array'
        ]);

        $query = $request->query;
        $bindings = $request->bindings ?? [];

        // Por seguridad, solo permitir consultas SELECT
        if (!preg_match('/^\s*SELECT\s+/i', trim($query))) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se permiten consultas SELECT por seguridad',
                'data' => null
            ], 400);
        }

        $result = $this->clickHouseService->executeCustomQuery($query, $bindings);
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Obtener información de la base de datos
     *
     * @return JsonResponse
     */
    public function getDatabaseInfo(): JsonResponse
    {
        $result = $this->clickHouseService->checkConnection();
        
        if (!$result['success']) {
            return response()->json($result, 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Información de la base de datos obtenida exitosamente',
            'data' => $result['data']
        ]);
    }

    /**
     * Obtener facturas pendientes de pago
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingBills(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer',
            'limit' => 'integer|min:1|max:100'
        ]);

        $result = $this->clickHouseService->getPendingBills(
            $request->user_id,
            $request->limit ?? 5
        );
        
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Verificar si las tablas de ClickHouse existen
     *
     * @return JsonResponse
     */
    public function checkTables(): JsonResponse
    {
        try {
            $repository = $this->clickHouseService->getDashboardRepository();
            
            // Verificar tabla Compras_old
            $comprasExists = false;
            try {
                $repository->select("SELECT 1 FROM Compras_old LIMIT 1");
                $comprasExists = true;
            } catch (Exception $e) {
                \Log::error('Tabla Compras_old no existe', ['error' => $e->getMessage()]);
            }

            // Verificar tabla Personas_old
            $personasExists = false;
            try {
                $repository->select("SELECT 1 FROM Personas_old LIMIT 1");
                $personasExists = true;
            } catch (Exception $e) {
                \Log::error('Tabla Personas_old no existe', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'compras_old_exists' => $comprasExists,
                    'personas_old_exists' => $personasExists,
                    'both_exist' => $comprasExists && $personasExists
                ]
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error verificando tablas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verificar estructura de la tabla Personas_old
     *
     * @return JsonResponse
     */
    public function checkPersonasStructure(): JsonResponse
    {
        try {
            $repository = $this->clickHouseService->getDashboardRepository();
            
            // Obtener estructura de la tabla
            $structure = $repository->select("DESCRIBE TABLE Personas_old");
            
            // Buscar columnas relacionadas con NombreFantansia
            $nombreColumns = array_filter($structure, function($column) {
                return stripos($column['name'], 'nombre') !== false || 
                       stripos($column['name'], 'fantansia') !== false ||
                       stripos($column['name'], 'fantasia') !== false;
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'structure' => $structure,
                    'nombre_columns' => array_values($nombreColumns)
                ]
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error verificando estructura: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener una muestra de datos de Personas_old para ver las columnas disponibles
     *
     * @return JsonResponse
     */
    public function getPersonasSample(): JsonResponse
    {
        try {
            $repository = $this->clickHouseService->getDashboardRepository();
            
            // Obtener una muestra de datos
            $sample = $repository->select("SELECT * FROM Personas_old LIMIT 1");
            
            return response()->json([
                'success' => true,
                'data' => [
                    'sample' => $sample,
                    'columns' => !empty($sample) ? array_keys($sample[0]) : []
                ]
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error obteniendo muestra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ejemplo básico de consulta a ClickHouse (método de compatibilidad)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function example(Request $request): JsonResponse
    {
        try {
            $query = "SELECT COUNT(1) as total FROM Comprobantes";
            $result = $this->clickHouseService->executeCustomQuery($query);
            
            return response()->json($result, $result['success'] ? 200 : 500);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error ejecutando consulta: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
}