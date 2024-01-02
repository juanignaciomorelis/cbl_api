<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetParameterRequest;
use App\Http\Requests\BudgetRequest;
use App\Http\Resources\BudgetResource;
use App\Http\Resources\Collection\BudgetCollection;
use App\Http\Services\BudgetService;
use App\Http\Services\JwtService;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;

class BudgetController extends Controller
{
    private BudgetService $budgetService;
    private JwtService $jwtService;

    public function __construct(JwtService $jwtService,BudgetService $budgetService){
        $this->budgetService = $budgetService;
        $this->jwtService  = $jwtService;
    }

    public function index(BudgetParameterRequest $request){

        $budgets =  $this->budgetService->getBudgets($request->query());

        return new BudgetCollection($budgets);
    }

    public function show(BudgetParameterRequest $request, $budget){
        return new BudgetResource($this->budgetService->getBudget($budget));
    }

    public function destroy($budget){
        $entity = $this->budgetService->delete($budget);
        if (is_null($entity)) {
            return response()->json('', 204);
        } else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    public function store(BudgetRequest $request){
        $response = $this->budgetService->store($request->all());
        return response()->json($response, 201);
    }
}