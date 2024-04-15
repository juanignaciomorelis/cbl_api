<?php

namespace App\Http\Controllers;


use App\Exceptions\ContabiliumException;
use App\Http\Services\SaleConditionService;
use Illuminate\Http\Request;

class SaleConditionController extends Controller
{
    public function __construct( public SaleConditionService $saleConditionService)
    {
    }

    public function index(Request $request)
    {
        return $this->saleConditionService->getSaleCondition();
    }

}