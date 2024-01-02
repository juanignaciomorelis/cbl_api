<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Requests\AttributeParametersRequest;
use App\Http\Requests\AttributeRequest;
use App\Http\Resources\Collection\AttributeCollection;
use App\Http\Requests\RestoreAttributeRequest;
use App\Http\Resources\AttributeResource;
use App\Http\Services\AttributeService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;

class AttributeController extends Controller
{
    public function __construct(public AttributeService $attributeService){
        if(!(JWTAuth::hasRole('CUSTOMERS_SALES') || JWTAuth::hasPermission([38,39])) || JWTAuth::hasPlan("Basic")) 
            throw new ContabiliumException('UNAUTHORIZED');     
    }
    
    public function store(AttributeRequest $request)
    {
        return $this->attributeService->save($request->all());
    }

    public function index(AttributeParametersRequest $request){
        $getAttribute =$this->attributeService->get($request->query());
        return new AttributeCollection($getAttribute);
    }

    public function destroy($attribute){
        return $this->attributeService->delete($attribute);        
    }

    public function update(AttributeRequest $request, $attribute){
        return $this->attributeService->updateAttribute($request->all(), $attribute);    
    }

    public function restore(RestoreAttributeRequest $request){
        return $this->attributeService->restoreAttribute($request->all());
    }

    public function activateAttribute($attribute){
        return $this->attributeService->activateAttribute($attribute);        
    }

    public function show($attribute){
        $getAttribute =$this->attributeService->getById($attribute);
        return new AttributeResource($getAttribute);
    }
}