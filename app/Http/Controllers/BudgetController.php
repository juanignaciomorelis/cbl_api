<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetParameterRequest;
use App\Http\Resources\Collection\BudgetCollection;
use App\Http\Services\BudgetService;
use App\Http\Services\JwtService;
use App\Providers\Addons\Facades\JWTAuth;
use App\Exceptions\ContabiliumException;

class BudgetController extends Controller
{
    private BudgetService $budgetService;
    private JwtService $jwtService;

    public function __construct(JwtService $jwtService,BudgetService $budgetService){
        $this->budgetService = $budgetService;
        $this->jwtService  = $jwtService;
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([54,55])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function index(BudgetParameterRequest $request){

        $budgets =  $this->budgetService->getBudgets($request->query());

        return new BudgetCollection($budgets);
    }
}