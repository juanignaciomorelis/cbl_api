<?php

namespace App\Http\Controllers;


use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\SalePointCollection;
use App\Http\Services\PuntoDeVentaService;
use App\Http\Services\SaleConditionService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;

class SalePointController extends Controller
{
    public function __construct()
    {
    }

    public function index(Request $request)
    {
        $salePointService = new PuntoDeVentaService( JWTAuth::country(), JWTAuth::id());

        return new SalePointCollection($salePointService->getSalePoints($request->query()));
    }

}