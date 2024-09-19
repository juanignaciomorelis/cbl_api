<?php

namespace App\Http\Controllers;

use App\Http\Services\LimitationService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;

class LimitationsController extends Controller
{
    public $limitationService;
    
    public function __construct(){
        $this->limitationService = new LimitationService(JWTAuth::id(), JWTAuth::country());
    }
    
    public function deleteIntegrations() {
        return $this->limitationService->deleteIntegrationsWhitPublications();
    }
}
