<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\ServiceRequest;
use App\Exceptions\ContabiliumException;
use App\Http\Requests\ConceptParameterRequest;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\ServiceConceptService;
use App\Http\Resources\Collection\ServiceCollection;

class ServiceController extends Controller
{
    public function __construct(public ServiceConceptService $service){
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function store(ServiceRequest $request){
        $response = $this->service->store($request->all());
        return response()->json($response, 201);
    }

    public function update(ServiceRequest $request, $concept){
        $result = $this->service->update(
            payload: $request->all(),
            id : $concept
        );

        return response()->json($result, 201);
    }

    public function index(ConceptParameterRequest $request){
        $concepts = $this->service->index($request->query());
        return new ServiceCollection($concepts);
    }
}
