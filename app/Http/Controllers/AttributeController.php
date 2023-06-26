<?php

namespace App\Http\Controllers;

use App\Exceptions\ContabiliumException;
use App\Http\Requests\AttributeRequest;
use App\Http\Services\AttributeService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Request;

class AttributeController extends Controller
{
    public function __construct(public AttributeService $attributeService){
        if(!JWTAuth::hasRole('CUSTOMERS_SALES') || !JWTAuth::hasPermission('CONCEPTS')) throw new ContabiliumException('UNAUTHORIZED');
    }
    
    public function saveAttribute(AttributeRequest $request)
    {
        $attribute = $this->attributeService->save($request);
        return true;
    }
}
