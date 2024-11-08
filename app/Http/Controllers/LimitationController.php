<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Services\LimitationService;
use App\Http\Requests\PlanLimitAccessRequest;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;

class LimitationController extends Controller
{
    private $limitationService;
    
    public function __construct(){
        //Revisar ¿Que pasa con el resto de los planes?
        //if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        $this->limitationService = new LimitationService(JWTAuth::id(), JWTAuth::country(), JWTAuth::plan());
    }

    public function showLimitations(Request $request) {
        return $this->limitationService->showLimitations(JWTAuth::plan(), $request->query());
    }

    public function changePlanLimitAccess(PlanLimitAccessRequest $request) {
        return $this->limitationService->changePlanLimitations($request->nextPlan, $request->restartTotals ?: false);
    }

    public function subtractLimitationUsage(Request $request){
        return $this->limitationService->subtractLimitationUsage($request->query(), JWTAuth::plan());
    }

    public function addLimitationUsage(Request $request){
        return $this->limitationService->addLimitationUsage($request->query(), JWTAuth::plan());
    }
    
    public function addTotalLimitations(){
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->addTotalLimitationsCount(JWTAuth::plan());
    }
        
    public function inactivateIntegrations() {
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->inactivateIntegrationsWithPublications();
    }
    
    public function inactivateSalesPoint(){
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->inactivateSalesPoint();
    }

    public function inactivateConcept(Request $request){
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->masiveInactivateConcept(($request->query())['deleteStock'] ?? 0);
    }

    public function deleteStocks() {
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->masiveDeleteStocks();
    }

    public function inactivateAdditionalUsers() {
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->inactivateAdditionalUsers();
    }

    public function inactivateCuits(){
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->inactivateCuits();
    }
    
    public function inactivateInventory(){
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->inactivateInventory();
    }
    
    public function defaultSalesCondition(){
        if(JWTAuth::plan() != 6 && JWTAuth::plan() != 100) throw new ContabiliumException('LIMITATIONS_UNAUTHORIZED_PLAN');
        return $this->limitationService->defaultSalesCondition();
    }
}