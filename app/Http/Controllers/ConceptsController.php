<?php

namespace App\Http\Controllers;

use App\Http\Resources\Collection\ConceptCollection;
use App\Http\Services\JwtService;
use App\Http\Services\ConceptService;
use App\Http\Requests\ConceptDeleteRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log; //log de errores

class ConceptsController extends Controller
{
    
    public function __construct(public ConceptService $conceptService){}

    public function index(Request $request){
        $concepts = $this->conceptService->getConcepts($request->query());
        return new ConceptCollection($concepts);
    }
    
    public function destroy(ConceptDeleteRequest $request, int $idConcepto){
        //Si pasa las rules del FormRequest continua
        try {
            $concept = $this->conceptService->deleteConcepts($idConcepto);
            return ($concept) ? response()->json('', 200):
                                response()->json(['code' => 'concept_not_found', 'message' => 'Concept not found.'], 404);
        } catch (Exception $exc) {
            Log::info('concept_delete_error', [$exc]); //Guardar informacion en el LOG
            return response()->json(['code' => 'concept_delete_error', 'message' => 'something went wrong while removing the concept.'], 400);
        }
    }
    
}