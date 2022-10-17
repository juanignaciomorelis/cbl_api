<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\CompanyService;

class CompanyController extends Controller
{
    public function CompaniesList(Request $request) {
        $dashboard_service = new CompanyService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $companiesList = $dashboard_service->CompaniesList(
                    $jwt_decode->userId,
                    $jwt_decode->country
                );

        return response()->json($companiesList, 200);
    }


    private function mockJwtService()
    {
        return new JwtService();
    }
}
