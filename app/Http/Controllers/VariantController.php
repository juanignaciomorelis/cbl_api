<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\VariantParameterRequest;
use App\Http\Services\VariantService;
use App\Http\Requests\VariantRequest;
use App\Http\Resources\Collection\VariantCollection;
use App\Http\Resources\VariantResource;
use Illuminate\Http\Request;

class VariantController extends Controller
{
    public function __construct(public VariantService $service){}

    public function store(VariantRequest $request){
        $response = $this->service->store($request->all());
        return response()->json($response, 201);
    }
    
    public function index(Request $request){
        $response = $this->service->index($request->query());
        return new VariantCollection($response);
    }

    public function show(VariantParameterRequest $request, $id){
        $response = $this->service->show($id);
        return new VariantResource($response);
    }
    
    public function update(VariantRequest $request, int $id){
        $response = $this->service->update($request->all(), $id);
        return response()->json($response, 201);
    }
    
    public function destroy(VariantParameterRequest $request, $conceptId) {
        $result = $this->service->delete($conceptId);
        return response()->json($result, 200);
    }
    
    public function destroyAll(VariantParameterRequest $request) {
        $result = $this->service->deleteAll();
        return response()->json($result, 200);
    }
}