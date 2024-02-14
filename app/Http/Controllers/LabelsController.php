<?php

namespace App\Http\Controllers;

use App\Http\Requests\LabelRequest;
use App\Http\Services\LabelService;

class LabelsController extends Controller
{
    public function __construct(public LabelService $label){
        //if(!JWTAuth::hasRole(2) || !JWTAuth::hasPermission([38,39])) throw new ContabiliumException('UNAUTHORIZED');
    }
    
    public function label(LabelRequest $request){
        return $this->label->store($request->all());        
    }
}
