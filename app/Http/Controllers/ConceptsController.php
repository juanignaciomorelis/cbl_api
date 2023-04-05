<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\ConceptCollection;
use App\Http\Services\JwtService;
use App\Http\Services\ConceptService;
use App\Http\Requests\ConceptDeleteRequest;
use Illuminate\Http\Request;

class ConceptsController extends Controller
{
    
    public function __construct(public ConceptService $conceptService){}

    public function index(Request $request){
        $concepts = $this->conceptService->getConcepts($request->query());
        return new ConceptCollection($concepts);
    }
    
    public function destroy(ConceptDeleteRequest $request, int $idConcepto){
        //Si pasa las rules del FormRequest prosigue
        $params = ['idConcepto' => $idConcepto, 'idUsuario' => 26];
                
        $concepts = $this->conceptService->deleteConcepts($params);
    }
    
}