<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\CompanyService;
use App\Http\Requests\CompanyChangeRequest;

class CompanyController extends Controller
{
    public function CompaniesList(Request $request) {

        $status = filter_var($request->query('status'), FILTER_VALIDATE_BOOLEAN);
        $view = filter_var($request->query('view'), FILTER_VALIDATE_BOOLEAN);
        $limit = filter_var($request->query('limit'), FILTER_VALIDATE_INT);

        $companyService = new CompanyService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));

        $additionalId = isset($jwtDecode->additional_id) ? $jwtDecode->additional_id : 0;

        $companiesList = $companyService->CompaniesList(
                $jwtDecode->userId,
                $jwtDecode->parent_id,
                $additionalId,
                $jwtDecode->country,
                $status,
                $view
        );

        /*
         * Se despagina en caso de no tener limit para no modificar el front en partes donde se
         * usa este metodo y no se necesita paginar
         */
        $paginateCompanyList = $limit ? collect($companiesList)->paginate($limit ? $limit : PHP_INT_MAX)
                                      : $companiesList;

        return response()->json($paginateCompanyList, 200);

    }

    public function changeCompany(CompanyChangeRequest $request) 
    {
        $companyService = new CompanyService();
        $jwtService = $this->mockJwtService();
        $jwtDecode  = $jwtService->decode($request->header('Authorization'));

        $companyChange = $companyService->changeCompany($request->userId, $jwtDecode);

        return response($companyChange['body'], $companyChange['http_code']);
    }


    private function mockJwtService()
    {
        return new JwtService();
    }
}
