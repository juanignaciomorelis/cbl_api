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
        $this->authorizeUser();

        $userId = JWTAuth::id();

        $productReport = ConfiguracionUsuario::where('IDUsuario', $userId)
            ->where('Nombre', 'ReporteProducto')
            ->first();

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
        $this->authorizeUser();

        $request->validate([
            'products' => 'required|boolean',
            'services' => 'required|boolean',
        ]);

        $userId = JWTAuth::id();
        $products = $request->input('products');
        $services = $request->input('services');

        ConfiguracionUsuario::updateOrCreate(
            ['IDUsuario' => $userId, 'Nombre' => 'ReporteProducto'],
            ['Valor' => $products ? '1' : '0']
        );

        ConfiguracionUsuario::updateOrCreate(
            ['IDUsuario' => $userId, 'Nombre' => 'ReporteServicio'],
            ['Valor' => $services ? '1' : '0']
        );

        return response()->json([
            'message' => 'Reports configuration updated successfully',
            'products' => $products,
            'services' => $services,
        ]);
    }

    /**
     * Validates if user is authenticated and has an allowed plan
     *
     * @throws ContabiliumException
     */
    private function authorizeUser(): void
    {
        if (JWTAuth::guest()) {
            throw new ContabiliumException('UNAUTHORIZED');
        }

        $allowedPlans = [4, 5, 103, 104, 105];

        if (!in_array(JWTAuth::plan(), $allowedPlans)) {
            throw new ContabiliumException('UNAUTHORIZED');
        }
    }
}
