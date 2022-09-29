<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\DashboardService;

class DashboardController extends Controller
{
    public function getPendingBills(Request $request)
    {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $pendingBills = $dashboard_service->getPendingBills($jwt_decode->userId, $jwt_decode->country);

        return $pendingBills;
    }

    public function getPendingPayment(Request $request)
    {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $pendingPayment = ['pendingPayment' => $dashboard_service->getPendingPayment($jwt_decode->userId, $jwt_decode->country)];

        return response()->json($pendingPayment, 200);
    }

    public function getSavingBanks(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $savingBanks = ['savingBanks' => $dashboard_service->getSavingBanks($jwt_decode->userId, $jwt_decode->country)];

        return response()->json($savingBanks, 200);
    }

    public function getChangeType(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $changeType = ['changeType' => $dashboard_service->getChangeType($jwt_decode->userId, $jwt_decode->country)];

        return response()->json($changeType, 200);
    }

    public function getNotifications(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $notifications = ['getNotifications' => $dashboard_service->getNotifications($jwt_decode->userId, $jwt_decode->country)];

        return response()->json($notifications, 200);
    }

    public function getComparativeSales(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

            # ToDo 
            # Agregar los siguientes parametros : string $user_type, $is_additional
        $comparativeSales = 
        [
            'comparativeSales' => $dashboard_service->getComparativeSales(
                    $jwt_decode->userId,
                    $jwt_decode->user_type,
                    $jwt_decode->is_additional,
                    $jwt_decode->country
                )
        ];

        return response()->json($comparativeSales, 200);
    }


    private function mockJwtService()
    {
        return new JwtService();
    }
}
