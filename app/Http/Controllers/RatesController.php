<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\RateService;
use App\Http\Resources\RateResource;

class RatesController extends Controller
{
    public function __construct(public RateService $rateService){
        //if(!JWTAuth::hasRole(2) || !JWTAuth::hasPermission([38,39])) throw new ContabiliumException('UNAUTHORIZED');
    }
    
    public function index()
    {
        $rates = $this->rateService->getRates(JWTAuth::country(), JWTAuth::user()->CondicionIva);
        
        return RateResource::collection($rates);
    }
    
    public function show(int $id)
    {
        $rate = $this->rateService->showRate($id);

        return new RateResource($rate);
    }
}