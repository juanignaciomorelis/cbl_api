<?php
namespace App\Http\Controllers;

use App\Models\Concept;
use Illuminate\Http\Request;
use App\Models\Scopes\UserScope;
use App\Http\Requests\ConceptRequest;
use App\Http\Services\ConceptService;
use App\Http\Resources\ConceptResource;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Resources\Collection\ConceptCollection;

class ConceptsController extends Controller
{
    
    public function __construct(public ConceptService $conceptService){
        if(!JWTAuth::hasRole(2) || !JWTAuth::hasPermission([38,39])) throw new ContabiliumException('UNAUTHORIZED');
    }

    public function index(Request $request){
        $concepts = $this->conceptService->getConcepts($request->query());
        return new ConceptCollection($concepts);
    }

    public function store(ConceptRequest $request){
        $result = $this->conceptService->storeConcept(
            payload: $request->all()
        );

        return response()->json($result, 201);
    }

    public function show($concept){
        $concept = $this->conceptService->getConcept($concept);
        return new ConceptResource($concept);
    }

    public function update(ConceptRequest $request, $concept){
        $result = $this->conceptService->updateConcept(
            payload: $request->all(),
            id : $concept
        );

        return response()->json($result, 201);
    }
}
