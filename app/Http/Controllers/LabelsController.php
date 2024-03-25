<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Services\LabelService;
use Illuminate\Http\Request;
use App\Http\Requests\LabelRequest;

class LabelsController extends Controller
{
    public function __construct(public LabelService $labelService){}
    
    public function create(LabelRequest $request) {
        return $this->labelService->createLabel($request);
    }
}
