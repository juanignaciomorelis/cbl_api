<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\ConceptCollection;
use App\Http\Services\ConceptService;
use Illuminate\Http\Request;

class ConceptsController extends Controller
{
    
    public function __construct(public ConceptService $conceptService){}

    public function index(Request $request){
        
        $concepts = $this->conceptService->getConcepts($request->query());
        return new ConceptCollection($concepts);
    }
}
