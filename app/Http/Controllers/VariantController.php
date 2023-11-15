<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Services\VariantService;
use App\Http\Requests\VariantRequest;

class VariantController extends Controller
{
    public function __construct(public VariantService $service){}

    public function store(VariantRequest $request){
        $response = $this->service->store($request->all());
        return response()->json($response, 201);
    }      
}