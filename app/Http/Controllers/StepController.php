<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Services\StepService;
use App\Http\Requests\StepRequest;

class StepController extends Controller
{
    public function __construct(public StepService $stepService){}
    public function validationSteps(StepRequest $request){
        $response = $this->stepService->validateStep($request);
        return response()->json($response, 200);
    }
    
    
    public function showChildConcepts(int $items = 0){
        $response = $this->stepService->getChildConcepts($items);
        return response()->json($response, 200);
    }
    
    public function updateChildConcepts(StepRequest $request){
        $response = $this->stepService->updateChildConcepts($request->unitPriceForAll, $request->ivaForAll, $request->Variante);
        return response()->json($response, 200);
    }
}
