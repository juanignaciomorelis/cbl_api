<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\LimitationService;

class LimitationController extends Controller
{
    private $limitationService;
    
    public function __construct(){
        if(JWTAuth::plan() != 6 ) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        $this->limitationService = new LimitationService(JWTAuth::id());
    }
    
    public function addTotalLimitations(){
        $response = $this->limitationService->addTotalLimitationsCount(JWTAuth::plan());
        return $response;
    }
}
