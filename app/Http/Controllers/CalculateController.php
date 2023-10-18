<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\CalculateRequest;
use App\Http\Services\PriceService;

class CalculateController extends Controller
{
    public function __construct(public PriceService $priceService){
    }
    
    public function calcFinalPrice(CalculateRequest $request) {
        $finalPrice = $this->priceService->finalPrice($request->price, $request->iva, $request->whitiva);
        return response()->json(['finalprice' => $finalPrice], 200);
    }
    
    public function calcProfitability(CalculateRequest $request) {
        $profitability = $this->priceService->profitability($request->price, $request->profitability);
        return response()->json(['profitability' => $profitability], 200);
    }
    
}