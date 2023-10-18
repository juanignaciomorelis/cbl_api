<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\CalculateRequest;
use App\Http\Services\PriceService;
use App\Http\Services\CalculateService;

class CalculateController extends Controller
{
    public function __construct(public PriceService $priceService, public CalculateService $calculateService){
    }
    
    public function calcPrice(CalculateRequest $request) {
        $price = $this->calculateService->calculatePrice($request->price, $request->iva, $request->profitability, $request->whitiva);
        return response()->json(['price' => $price], 200); 
    }
}