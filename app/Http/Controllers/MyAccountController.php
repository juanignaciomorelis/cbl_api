<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Models\ConfiguracionUsuario;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MyAccountController extends Controller
{
    /**
     * Get reports configuration
     * 
     * @return JsonResponse
     */
    public function getReportsConfig(): JsonResponse
    {
        // Validar JWT
        if (JWTAuth::guest()) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        // Validar planes permitidos (103, 104, 105)
        $allowedPlans = [103, 104, 105];
        if (!in_array(JWTAuth::plan(), $allowedPlans)) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        $userId = JWTAuth::id();

        // Obtener configuración de reporte de productos
        $productReport = ConfiguracionUsuario::where('IDUsuario', $userId)
            ->where('Nombre', 'ReporteProducto')
            ->first();

        // Obtener configuración de reporte de servicios
        $serviceReport = ConfiguracionUsuario::where('IDUsuario', $userId)
            ->where('Nombre', 'ReporteServicio')
            ->first();

        return response()->json([
            'products' => $productReport ? (bool)$productReport->Valor : false,
            'services' => $serviceReport ? (bool)$serviceReport->Valor : false,
        ]);
    }

    /**
     * Update reports configuration
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function updateReportsConfig(Request $request): JsonResponse
    {
        // Validar JWT
        if (JWTAuth::guest()) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        // Validar planes permitidos (103, 104, 105)
        $allowedPlans = [103, 104, 105];
        if (!in_array(JWTAuth::plan(), $allowedPlans)) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        // Validar request
        $request->validate([
            'products' => 'required|boolean',
            'services' => 'required|boolean',
        ]);

        $userId = JWTAuth::id();
        $products = $request->input('products');
        $services = $request->input('services');

        // Actualizar o crear configuración de reporte de productos
        ConfiguracionUsuario::updateOrCreate(
            [
                'IDUsuario' => $userId,
                'Nombre' => 'ReporteProducto'
            ],
            [
                'Valor' => $products ? '1' : '0'
            ]
        );

        // Actualizar o crear configuración de reporte de servicios
        ConfiguracionUsuario::updateOrCreate(
            [
                'IDUsuario' => $userId,
                'Nombre' => 'ReporteServicio'
            ],
            [
                'Valor' => $services ? '1' : '0'
            ]
        );

        return response()->json([
            'message' => 'Reports configuration updated successfully',
            'products' => $products,
            'services' => $services,
        ]);
    }
} 