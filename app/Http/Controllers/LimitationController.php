<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\LimitationService;
use Illuminate\Http\Request;
use App\Http\Requests\PlanLimitAccessRequest;

class LimitationController extends Controller
{
    private $limitationService;
    
    public function __construct(){
        $this->limitationService = new LimitationService(JWTAuth::id(), JWTAuth::country(), JWTAuth::plan());
    }
    
    public function addTotalLimitations(){
        if(JWTAuth::plan() != 6) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        $response = $this->limitationService->addTotalLimitationsCount(JWTAuth::plan());
        return $response;
    }
        
    public function deleteIntegrations() {
        return $this->limitationService->deleteIntegrationsWhitPublications();
    }
    
    public function changePlanLimitAccess(PlanLimitAccessRequest $request) {
        return $this->limitationService->changePlanLimitations($request->nextPlan);
    }

    public function showLimitations(Request $request) {
        return $this->limitationService->showLimitations(JWTAuth::plan(), $request->query());
    }

    public function addLimitationUsage(Request $request){
        return $this->limitationService->addLimitationUsage($request->query(), JWTAuth::plan());
    }

    public function subtractLimitationUsage(Request $request){
        return $this->limitationService->subtractLimitationUsage($request->query(), JWTAuth::plan());
    }
    
    public function inactivateSalesPoint(){
        if(JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->inactivateSalesPoint();
    }

    public function masiveInactivateConcept(){
        return $this->limitationService->masiveInactivateConcept();
    }

    public function deleteAdditionalUsers() {
        return $this->limitationService->deleteAdditionalUsers();
    }

    public function inactivateCuits(){
        if(JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->inactivateCuits();
    }
}