<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Services\ClickHouseService;
use App\Http\Services\JwtService;
use App\Exceptions\ContabiliumException;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\ClickHouse\SalesRequest;
use App\Http\Requests\ClickHouse\CustomersRankingRequest;
use App\Http\Requests\ClickHouse\PendingPaymentsRequest;
use App\Http\Requests\ClickHouse\VatPositionRequest;
use App\Http\Requests\ClickHouse\PendingBillsRequest;
use App\Http\Requests\ClickHouse\SalesVsBuysRequest;
use App\Http\Requests\ClickHouse\UnitsSoldRequest;
use App\Http\Requests\ClickHouse\LastUpdateRequest;
use App\Http\Requests\ClickHouse\SalesByChannelRequest;
use App\Http\Requests\ClickHouse\MinimumStockRequest;
use App\Http\Resources\ClickHouse\SalesResource;
use App\Http\Resources\ClickHouse\CustomersRankingResource;
use App\Http\Resources\ClickHouse\PendingPaymentsCollection;
use App\Http\Resources\ClickHouse\PendingPaymentsResource;
use App\Http\Resources\ClickHouse\VatPositionResource;
use App\Http\Resources\ClickHouse\UnitsSoldResource;
use App\Http\Resources\ClickHouse\SalesVsBuysCollection;
use Illuminate\Http\JsonResponse;

class ClickHouseController extends Controller
{
    protected $clickHouseService;

    public function __construct(ClickHouseService $clickHouseService)
    {
        $this->clickHouseService = $clickHouseService;
    }

    /**
     * Obtener comparación de ventas vs compras
     *
     * @param SalesVsBuysRequest $request
     * @return JsonResponse
     */
    public function salesVsBuys(SalesVsBuysRequest $request): JsonResponse
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';
            $validated = $request->validated();

            $result = $this->clickHouseService->getSalesVsBuys(
                $jwt_decode->userId,
                $validated['reportCurrency'] ?? 'ARS',
                $dbCountry,
                $jwt_decode->user_type,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0,
                $validated['period'] ?? 'last6Months'
            );
            
            // Log para debugging
            \Log::info('ClickHouseController - salesVsBuys result:', [
                'result' => $result,
                'result_type' => gettype($result),
                'is_array' => is_array($result),
                'count' => is_array($result) ? count($result) : 'not_array'
            ]);
            
            // La respuesta ahora viene directamente como array con la estructura correcta
            return response()->json($result);
        });
    }

    /**
     * Obtener ranking de clientes
     *
     * @param CustomersRankingRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function customersRanking(CustomersRankingRequest $request)
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';
            $validated = $request->validated();

            $result = $this->clickHouseService->getCustomersRanking(
                $jwt_decode->userId,
                '', // start_date no se usa
                '', // end_date no se usa
                $validated['limit'] ?? 5,
                $validated['reportCurrency'] ?? 'ARS',
                $validated['period'] ?? 'lastWeek',
                $dbCountry
            );
            
            return response()->json($result);
        });
    }

    /**
     * Obtener pagos pendientes
     *
     * @param PendingPaymentsRequest $request
     * @return PendingPaymentsCollection
     */
    public function pendingPayments(PendingPaymentsRequest $request): JsonResponse
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';

            $result = $this->clickHouseService->getPendingPayments(
                $jwt_decode->userId,
                $dbCountry
            );
            
            // Procesar los datos manualmente
            $items = $result['Items'] ?? [];
            $totalItems = $result['TotalItems'] ?? 0;
            
            $processedItems = [];
            foreach ($items as $item) {
                $processedItems[] = new PendingPaymentsResource($item);
            }
            
            return response()->json([
                'items' => $processedItems,
                'totalItems' => (int) $totalItems,
            ]);
        });
    }

    /**
     * Obtener posición de IVA
     *
     * @param VatPositionRequest $request
     * @return VatPositionResource
     */
    public function vatPosition(VatPositionRequest $request): VatPositionResource
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $validated = $request->validated();
            
            // Obtener país únicamente del JWT
            $dbCountry = $jwt_decode->country ?? 'ar';

            $result = $this->clickHouseService->getVatPosition(
                $jwt_decode->userId,
                $validated['currentMonth'] ?? false,
                $dbCountry
            );
            
            return new VatPositionResource($result);
        });
    }

    /**
     * Obtener unidades vendidas
     *
     * @param UnitsSoldRequest $request
     * @return UnitsSoldResource
     */
    public function unitsSold(UnitsSoldRequest $request): UnitsSoldResource
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';

            $result = $this->clickHouseService->getUnitsSold(
                $jwt_decode->userId,
                $dbCountry
            );
            
            return new UnitsSoldResource($result);
        });
    }

    /**
     * Obtener ventas
     *
     * @param SalesRequest $request
     * @return SalesResource
     */
    public function getSales(SalesRequest $request): SalesResource
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';

            $result = $this->clickHouseService->getSales(
                $jwt_decode->userId,
                $request->validated()['reportCurrency'],
                $dbCountry
            );
            
            return new SalesResource($result);
        });
    }

    /**
     * Obtener facturas pendientes (para dashboard)
     *
     * @param PendingBillsRequest $request
     * @return JsonResponse
     */
    public function pendingBills(PendingBillsRequest $request): JsonResponse
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';

            $result = $this->clickHouseService->getPendingBills(
                $jwt_decode->userId,
                $dbCountry,
                $jwt_decode->user_type,
                $jwt_decode->is_additional,
                $jwt_decode->additional_id ?? 0
            );
            
            return response()->json($result);
        });
    }

    /**
     * Obtener última actualización del dashboard
     *
     * @param LastUpdateRequest $request
     * @return JsonResponse
     */
    public function lastDashboardUpdate(LastUpdateRequest $request): JsonResponse
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';

            // Devolver fecha de ayer en formato d/m/Y
            $yesterday = gmdate('d/m/Y', strtotime('yesterday'));
            return response()->json([
                'lastUpdate' => $yesterday
            ]);
        });
    }

    /**
     * Obtener ventas por canal
     *
     * @param SalesByChannelRequest $request
     * @return JsonResponse
     */
    public function salesByChannel(SalesByChannelRequest $request): JsonResponse
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';
            $validated = $request->validated();

            $result = $this->clickHouseService->getSalesByChannel(
                $jwt_decode->userId,
                $validated['period'] ?? 'currentMonth',
                $validated['channelsId'] ?? '',
                $dbCountry
            );
            
            return response()->json($result);
        });
    }

    /**
     * Obtener stock mínimo
     *
     * @param MinimumStockRequest $request
     * @return JsonResponse
     */
    public function minimumStock(MinimumStockRequest $request): JsonResponse
    {
        return $this->handleRequest(function() use ($request) {
            $jwt_decode = $this->getJwtDecoded($request);
            $dbCountry = $jwt_decode->country ?? 'ar';

            $result = $this->clickHouseService->getMinimumStock(
                $jwt_decode->userId,
                $dbCountry
            );
            
            return response()->json($result);
        });
    }

    
    /**
     * Maneja la lógica común de try-catch para todos los métodos
     *
     * @param callable $callback
     * @return mixed
     * @throws ContabiliumException
     */
    private function handleRequest(callable $callback)
    {
        try {
            return $callback();
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            // Log del error original para debugging
            \Log::error('Error en endpoint ClickHouse: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Decodifica el JWT del request con validación
     *
     * @param \Illuminate\Foundation\Http\FormRequest $request
     * @return object
     * @throws ContabiliumException
     */
    private function getJwtDecoded(\Illuminate\Foundation\Http\FormRequest $request)
    {
        $authHeader = $request->header('Authorization');
        
        if (!$authHeader) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($authHeader);
            
            // Validar que el JWT contenga los campos necesarios
            if (!isset($jwt_decode->userId) || !isset($jwt_decode->country)) {
                throw new ContabiliumException('UNAUTHORIZED');
            }
            
            return $jwt_decode;
        } catch (\Exception $e) {
            \Log::error('Error decodificando JWT: ' . $e->getMessage());
            throw new ContabiliumException('UNAUTHORIZED');
        }
    }

    /**
     * Crea una instancia del servicio JWT
     *
     * @return JwtService
     */
    private function mockJwtService()
    {
        return new JwtService();
    }
}