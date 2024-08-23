<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\DashboardService;
use App\Http\Requests\ReadNotificationRequest;
use App\Http\Requests\ChangeTypeRequest;

class DashboardController extends Controller
{
    public function getPendingBills(Request $request)
    {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $userId = $this->getUser($jwt_decode);

        $pendingBills = $dashboard_service->getPendingBills(
            $userId,
            $jwt_decode->is_additional,
            $jwt_decode->user_type,
            $jwt_decode->parent_id,
            $jwt_decode->country
        );

        return $pendingBills;
    }

    public function getPendingPayment(Request $request)
    {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $userId = $jwt_decode->additional_id ? $jwt_decode->additional_id : $jwt_decode->userId;

        $pendingPayment = $dashboard_service->getPendingPayment(
            $userId,
            $jwt_decode->is_additional,
            $jwt_decode->user_type,
            $jwt_decode->parent_id,
            $jwt_decode->country
        );

        if ( in_array("Error", $pendingPayment)) {
            return response(null,403);
        }


        return response()->json($pendingPayment, 200);
    }

    public function getSavingBanks(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $userId = $jwt_decode->additional_id ? $jwt_decode->additional_id : $jwt_decode->userId;

        $savingBanks = ['savingBanks' => $dashboard_service->getSavingBanks(
            $userId,
            $jwt_decode->user_type,
            $jwt_decode->is_additional,
            $jwt_decode->plan_name, 
            $jwt_decode->country,)
        ];

        if (in_array("Error", $savingBanks['savingBanks'])) {
            return response(null,403);
        }

        return response()->json($savingBanks, 200);
    }
    

    public function getChangeType(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $changeType = $dashboard_service->getChangeType($jwt_decode->userId, $jwt_decode->country);

        return response()->json($changeType, 200);
    }


    public function updateChangeType(ChangeTypeRequest $request) {
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));

        $dashboardService = new DashboardService();
        $update = $dashboardService->updateChangeType($jwtDecode->userId, $request, $jwtDecode->country);

        $message = $update ? null : ['error' => 'Error while update user change type'];
        
        return response($message, ($update ? 200 : 400));
    }


    public function getNotifications(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $userId = $jwt_decode->additional_id ? $jwt_decode->additional_id : $jwt_decode->userId;

        $notifications = $dashboard_service->getNotifications($userId, $jwt_decode->is_additional, $jwt_decode->country);
        
        $notifications = ['getNotifications' => $notifications];

        return response()->json($notifications, 200);
    }


    public function readNotification(ReadNotificationRequest $request) {
        $dashboardService = new DashboardService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));
        

        $updateAlert = $dashboardService->readNotifications(
            $jwtDecode->userId,
            $jwtDecode->country,
            $request->IdAlert
        );

        return $updateAlert ? response(null,200) : response(null,403);

    }


    public function ComparativeSales(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $userId = $jwt_decode->additional_id ? $jwt_decode->additional_id : $jwt_decode->userId;

        $comparativeSales = $dashboard_service->ComparativeSales(
                    $userId,
                    $jwt_decode->user_type,
                    $jwt_decode->is_additional,
                    $jwt_decode->parent_id,
                    $jwt_decode->country
                );

        if (in_array("Error", $comparativeSales)) {
            return response(null,403);
        }

        return response()->json($comparativeSales, 200);
    }


    public function salesVsBuys(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $userId = $jwt_decode->additional_id ? $jwt_decode->additional_id : $jwt_decode->userId;

        $salesVsBuys = $dashboard_service->salesVsBuys(
                    $userId,
                    $jwt_decode->user_type,
                    $jwt_decode->is_additional,
                    $jwt_decode->parent_id,
                    $jwt_decode->country
                );

        if (in_array("Error", $salesVsBuys)) {
            return response(null,403);
        }

        return response()->json($salesVsBuys, 200);
    }


    public function AnnualSales(Request $request) {
        $dashboard_service = new DashboardService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));
        
        $userId = $this->getUser($jwt_decode);

        $annualSales = $dashboard_service->AnnualSales(
                    $userId,
                    $jwt_decode->user_type,
                    $jwt_decode->is_additional,
                    $jwt_decode->parent_id,
                    $jwt_decode->country
                );
            
        if (in_array("Error", $annualSales)) {
            return response(null,403);
        }
        if (in_array(400, $annualSales)) {
            return response()->json($annualSales[0], 400);
        }
    
        return response()->json($annualSales, 200);
    }

    public function closedPopUp(Request $request) {
        $dashboardService   = new DashboardService();
        $jwtService         = $this->mockJwtService();
        $jwtDecode          = $jwtService->decode($request->header('Authorization'));

        $closedPopUp = $dashboardService->closedPopUp(
            $jwtDecode->userId,
            $jwtDecode->user_type,
            $jwtDecode->parent_id,
            $jwtDecode->automatic_debit,
            $jwtDecode->plan_days_expired,
            $jwtDecode->country
        );

        return $closedPopUp;
    }

    public function expiredPlanNotifications(Request $request) {

        $dashboardService   = new DashboardService();
        $jwtService         = $this->mockJwtService();
        $jwtDecode          = $jwtService->decode($request->header('Authorization'));

        $showNotifications          = $dashboardService->ShowNotifications(
            $jwtDecode->userId,
            $jwtDecode->user_type,
            $jwtDecode->parent_id,
            $jwtDecode->automatic_debit,
            $jwtDecode->plan_days_expired,
            $jwtDecode->country
        );

        return $showNotifications;
    }

    private function getUser($jwt_decode)
    {
        if ($jwt_decode->additional_id) {      
            $userId = $jwt_decode->additional_id && $jwt_decode->parent_id ? $jwt_decode->userId : $jwt_decode->additional_id;
        } else {
            $userId = $jwt_decode->userId;
        }
        return $userId;
    }
    
    private function mockJwtService()
    {
        return new JwtService();
    }
}
