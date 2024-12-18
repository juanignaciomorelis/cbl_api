<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\ComboRequest;
use App\Http\Services\ComboService;
use App\Exceptions\ContabiliumException;
use App\Http\Requests\ConceptParameterRequest;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Resources\Collection\ComboCollection;

class ComboController extends Controller
{
    public function __construct(public ComboService $service){
        if((JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) && (!JWTAuth::hasPlan(['Freemium', 'Prueba']) || JWTAuth::country() != 'ar')) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function store(ComboRequest $request){
        $response = $this->service->store($request->all());
        return response()->json($response, 201);
    }

    public function update(ComboRequest $request, $concept){
        $result = $this->service->update(
            payload: $request->all(),
            id : $concept
        );

        return response()->json($result, 201);
    }

    public function index(ConceptParameterRequest $request){
        $concepts = $this->service->index($request->query());
        return new ComboCollection($concepts);
    }

}
