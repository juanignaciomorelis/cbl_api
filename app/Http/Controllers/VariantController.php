<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\VariantService;
use App\Http\Requests\VariantRequest;

class VariantController extends Controller
{
    public function __construct(
            public VariantService $variantService,
            ){}

    public function store(VariantRequest $request){
        dd('hola');

        //$response = $this->$variantService->store($request->all());
        //return response()->json($response, 201);
    }
            
}
