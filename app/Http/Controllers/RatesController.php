<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\RateService;

class RatesController extends Controller
{
    public function __construct(public RateService $rateService){
        //if(!JWTAuth::hasRole(2) || !JWTAuth::hasPermission([38,39])) throw new ContabiliumException('UNAUTHORIZED');
    }
    
    public function index()
    {
        return $this->rateService->getRates(JWTAuth::country(), JWTAuth::user()->CondicionIva);
    }
    
    public function show(int $id)
    {
        return $this->rateService->showRate($id);
    }
}