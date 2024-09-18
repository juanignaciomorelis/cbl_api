<?php

namespace App\Http\Controllers;

use App\Http\Services\LimitationService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;

class LimitationsController extends Controller
{
    public function __construct(public LimitationService $conceptService){
        
    }
    
    //
}
