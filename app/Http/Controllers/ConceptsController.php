<?php
namespace App\Http\Controllers;

use Exception;
use App\Contracts\Concept;
use App\Http\Requests\ConceptRequest;
use App\Http\Services\ConceptService;
use App\Http\Resources\ConceptResource;
use App\Models\Concept as ConceptModel;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Requests\ConceptDeleteRequest;
use App\Http\Requests\ConceptParameterRequest;
use App\Http\Resources\Collection\ConceptCollection;
use Illuminate\Support\Facades\Log; //log de errores

class ConceptsController extends Controller
{
    
    public function __construct(public ConceptService $concept){
        if(!JWTAuth::hasRole(2) || !JWTAuth::hasPermission([38,39])) throw new ContabiliumException('UNAUTHORIZED');
    }

    public function filter(ConceptParameterRequest $request){
        $concepts = $this->concept->filter($request->query());
        return new ConceptCollection($concepts);
    }
    
    public function destroy(ConceptDeleteRequest $request, int $idConcepto){
        //Si pasa las rules del FormRequest continua
        try {
            $concept = $this->concept->deleteConcepts($idConcepto);
            return ($concept) ? response()->json('', 200):
                                response()->json(['code' => 'concept_not_found', 'message' => 'Concept not found.'], 404);
        } catch (Exception $exc) {
            Log::info('concept_delete_error', [$exc]); //Guardar informacion en el LOG
            return response()->json(['code' => 'badrequest', 'message' => 'Bad Request.'], 400);
        }
    }
    
    public function show(ConceptParameterRequest $request, $concept){
        $concept = $this->concept->getConcept($concept);
        return new ConceptResource($concept);
    }

}
