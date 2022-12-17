<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\CompanyService;
use App\Http\Requests\CompanyChangeRequest;

class CompanyController extends Controller
{
    public function CompaniesList(Request $request) {
        $companyService = new CompanyService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));
        
        $additionalId = isset($jwtDecode->additional_id) ? $jwtDecode->additional_id : 0;

        $companiesList = $companyService->CompaniesList(
                    $jwtDecode->userId,
                    $jwtDecode->parent_id,
                    $additionalId,
                    $jwtDecode->country
                );

        return response()->json($companiesList, 200);
    }

    public function changeCompany(CompanyChangeRequest $request) 
    {
        $companyService = new CompanyService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));
        $additionalId = 0;
        $additionalType = null;

        if (isset($jwtDecode->additional_id)) {
            $additionalId = $jwtDecode->additional_id;
            $additionalType = $jwtDecode->user_type;
        }

        $companyChange = $companyService->changeCompany(
                    $jwtDecode->userId,
                    $jwtDecode->parent_id,
                    $additionalId,
                    $additionalType,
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
