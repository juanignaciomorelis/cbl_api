<?php

namespace App\Http\Controllers;

use App\Http\Services\ConceptService;
use Illuminate\Http\Request;

class ConceptsController extends Controller
{
    
    public function __construct(public ConceptService $conceptService){}

    public function getConcepts(Request $request){
        dd('here');
    }
}
