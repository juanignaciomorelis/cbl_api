<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Services\StepService;
use App\Http\Requests\StepRequest;

class StepController extends Controller
{
    public function __construct(public StepService $stepService){}
    
    public function validation(StepRequest $request){
        $response = $this->stepService->validateStep($request);
        return response()->json($response, 200);
    }
    
    public function childConcepts(){
        
    }
}
