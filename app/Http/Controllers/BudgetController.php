<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetParameterRequest;
use App\Http\Requests\BudgetRequest;
use App\Http\Resources\BudgetResource;
use App\Http\Requests\ElasticMailRequest;
use App\Http\Resources\Collection\BudgetCollection;
use App\Http\Services\BudgetService;
use App\Exceptions\ContabiliumException;

class BudgetController extends Controller
{
    private BudgetService $budgetService;

    public function __construct(BudgetService $budgetService)
    {
        $this->budgetService = $budgetService;
    }

    public function index(BudgetParameterRequest $request)
    {
        $budgets = $this->budgetService->getBudgets($request->query());
        return new BudgetCollection($budgets);
    }

    public function show(BudgetParameterRequest $request, $budget)
    {
        return new BudgetResource($this->budgetService->getBudget($budget));
    }

    public function destroy(BudgetParameterRequest $request, $budget)
    {
        $entity = $this->budgetService->delete($budget);
        if (is_null($entity)) {
            return response()->json('', 204);
        } else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
    }

    public function store(BudgetRequest $request)
    {
        $response = $this->budgetService->store($request->all());
        return response()->json($response, 201);
    }

    public function update(BudgetRequest $request, int $id)
    {
        $response = $this->budgetService->update($request->all(), $id);
        return response()->json($response, 201);
    }

    public function export(BudgetParameterRequest $request)
    {
        return $this->budgetService->excelExport($request->all());
    }
    
    public function sendMail(ElasticMailRequest $request)
    {
        return $this->budgetService->sendMail($request->all());
    }

    public function lastNumber()
    {
        return response()->json($this->budgetService->lastNumber(), 200);
    }
}