<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Services\ClickHouseService;
use App\Http\Services\JwtService;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Enums\Plans;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class ClickHouseController extends Controller
{
    protected $clickHouseService;
    const ROL_PROVIDERS_SALES   = 1;
    const ROL_CUSTOMERS_SALES   = 2;
    const ROL_TREASURY          = 3;
    const ROL_REPORTS           = 4;
    const ROL_TOOLS             = 5;
    const ROL_RRHH              = 6;
    const ROL_ACCOUNTING        = 7;
    const ROL_INVENTORIES       = 8;

    public function __construct(ClickHouseService $clickHouseService)
    {
        $this->clickHouseService = $clickHouseService;
    }

    /**
     * Obtener comparación de ventas vs compras
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function salesVsBuys(Request $request): JsonResponse
    {
        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($request->header('Authorization'));

            $this->validateUserPermissionsForReports($jwt_decode);

            // No se requieren parámetros de fecha ya que usa automáticamente los últimos 6 meses
            $result = $this->clickHouseService->getSalesVsBuys(
                $jwt_decode->userId,
                '', // start_date no se usa
                '', // end_date no se usa
                $request->reportCurrency ?? 'ARS'
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ranking de clientes
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function customersRanking(Request $request): JsonResponse
    {
        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($request->header('Authorization'));

            $this->validateUserPermissionsForSales($jwt_decode);

            // No se requieren parámetros de fecha ya que usa automáticamente la semana anterior
            $result = $this->clickHouseService->getCustomersRanking(
                $jwt_decode->userId,
                '', // start_date no se usa
                '', // end_date no se usa
                $request->limit ?? 5,
                $request->reportCurrency ?? 'ARS'
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener pagos pendientes
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function pendingPayments(Request $request): JsonResponse
    {

        $jwt_service = $this->mockJwtService();
        $jwt_decode = $jwt_service->decode($request->header('Authorization'));

        $this->validateUserPermissionsForReports($jwt_decode);

        $this->validateUserPlan($jwt_decode);


        try {

            $result = $this->clickHouseService->getPendingPayments(
                $jwt_decode->userId,
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener posición de IVA
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function vatPosition(Request $request): JsonResponse
    {
        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($request->header('Authorization'));

            $this->validateUserPermissionsForReports($jwt_decode);

            $result = $this->clickHouseService->getVatPosition(
                $jwt_decode->userId,
                $request->currentMonth ?? false
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener unidades vendidas
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function unitsSold(Request $request): JsonResponse
    {
        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($request->header('Authorization'));

            $this->validateUserPermissionsForSales($jwt_decode);

            $result = $this->clickHouseService->getUnitsSold(
                $jwt_decode->userId
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener ventas
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getSales(Request $request): JsonResponse
    {
        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($request->header('Authorization'));

            $this->validateUserPermissionsForSales($jwt_decode);

            $result = $this->clickHouseService->getSales(
                $jwt_decode->userId,
                $request->reportCurrency ?? 'ARS'
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener facturas pendientes (para dashboard)
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function pendingBills(Request $request): JsonResponse
    {
        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($request->header('Authorization'));

            $this->validateUserPermissionsForSales($jwt_decode);

            $this->validateUserPlan($jwt_decode);

            $filters = $request->filters ?? [];

            $result = $this->clickHouseService->getPendingBills(
                $jwt_decode->userId,
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    /**
     * Obtener última actualización del dashboard
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function lastDashboardUpdate(Request $request): JsonResponse
    {
        try {
            $jwt_service = $this->mockJwtService();
            $jwt_decode = $jwt_service->decode($request->header('Authorization'));

            $this->validateUserPermissionsForReports($jwt_decode);

            $result = $this->clickHouseService->getLastDashboardUpdate(
                $jwt_decode->userId
            );
            
            return response()->json($result);
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }
    
    private function mockJwtService()
    {
        return new JwtService();
    }

    private function validateUserPermissionsForReports($jwt_decode)
    {
        // Si es usuario tipo C, no tiene permisos
        if ($jwt_decode->user_type === "C") {
            throw new ContabiliumException('USER_NOT_ALLOWED');
        }
        
        // Si es usuario adicional tipo B, debe tener TODOS los roles requeridos
        if ($jwt_decode->is_additional && $jwt_decode->user_type === "B") {
            $requiredRoles = [self::ROL_CUSTOMERS_SALES, self::ROL_PROVIDERS_SALES, self::ROL_REPORTS];
            foreach ($requiredRoles as $role) {
                if (!JWTAuth::hasRole([$role])) {
                    throw new ContabiliumException('USER_NOT_ALLOWED');
                }
            }
        }
    }

    private function validateUserPermissionsForSales($jwt_decode)
    {
        // Si es usuario tipo C, no tiene permisos
        if ($jwt_decode->user_type === "C") {
            throw new ContabiliumException('USER_NOT_ALLOWED');
        }
        
        // Si es usuario adicional tipo B, debe tener el rol requerido
        if ($jwt_decode->is_additional && $jwt_decode->user_type === "B") {
            if (!JWTAuth::hasRole([self::ROL_CUSTOMERS_SALES])) {
                throw new ContabiliumException('USER_NOT_ALLOWED');
            }
        }
    }

    private function validateUserPlan($jwt_decode)
    {
        if (isset($jwt_decode->plan_id) && (
            $jwt_decode->plan_id == Plans::Freemium->value || 
            $jwt_decode->plan_id == Plans::Basic->value || 
            $jwt_decode->plan_id == Plans::BasicNew->value)) {
            throw new ContabiliumException('USER_PLAN_NOT_ALLOWED');
        }
    }
}