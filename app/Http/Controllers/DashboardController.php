<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\DashboardService;

class DashboardController extends Controller
{
    public function getFacturasPendientes(Request $request)
    {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $facturasPendientes = $dashboard_service->getFacturasPendientes($jwt_decode->userId, $jwt_decode->country);

        return $facturasPendientes;
    }

    private function mockJwtService()
    {
        return new JwtService();
    }
}
