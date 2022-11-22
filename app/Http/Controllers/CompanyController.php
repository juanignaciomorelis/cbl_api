<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\CompanyService;

class CompanyController extends Controller
{
    public function CompaniesList(Request $request) {
        $companyService = new CompanyService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));

        $companiesList = $companyService->CompaniesList(
                    $jwtDecode->userId,
                    $jwtDecode->parent_id,
                    $jwtDecode->is_additional,
                    $jwtDecode->country
                );

        return response()->json($companiesList, 200);
    }

    public function changeCompany(Request $request) 
    {
        if (empty($request->userId) || !is_int($request->userId)) {
            return response(NULL, 400);
        }

        $companyService = new CompanyService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));

        $companyChange = $companyService->changeCompany(
                    $jwtDecode->userId,
                    $jwtDecode->parent_id,
                    $request->userId,
                    $jwtDecode->country
                );

        return response($companyChange['body'], $companyChange['http_code']);
    }


    private function mockJwtService()
    {
        return new JwtService();
    }
}
