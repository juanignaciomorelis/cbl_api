<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\LimitationService;

class LimitationController extends Controller
{
    private $limitationService;
    
    public function __construct(){
        $this->limitationService = new LimitationService(JWTAuth::id());
    }
    
    public function addTotalLimitations(){
        $response = $this->limitationService->addTotalLimitationsCount(JWTAuth::plan());
        return $response;
    }
}
