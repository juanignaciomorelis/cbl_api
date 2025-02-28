<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\SaleConditionCollection;
use App\Http\Services\SaleConditionService;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;

class SaleConditionController extends Controller
{
    public function __construct( public SaleConditionService $saleConditionService)
    {
    }

    public function index(Request $request)
    {
        return new SaleConditionCollection($this->saleConditionService->getSaleCondition(JWTAuth::id(), $request->active ?? false));
    }

}