<?php
namespace App\Http\Controllers;

use Exception;
use App\Contracts\Concept;
use App\Http\Requests\ConceptRequest;
use App\Http\Services\ConceptService;
use App\Http\Resources\ConceptResource;
use App\Models\Concept as ConceptModel;
use App\Exceptions\ContabiliumException;
use App\Http\Requests\ComboRequest;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Requests\ConceptDeleteRequest;
use App\Http\Requests\ConceptParameterRequest;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\ServiceRequest;
use App\Http\Resources\Collection\ConceptCollection;
use App\Http\Services\ComboService;
use App\Http\Services\ProductService;
use App\Http\Services\ServiceConceptService;
use Illuminate\Support\Facades\Log; //log de errores

class ConceptsController extends Controller
{
    
    public function __construct(
        public ConceptService $concept,
        public ProductService $product,
        public ServiceConceptService $service,
        public ComboService $combo,
        ){
        if(JWTAuth::hasRole(2) || JWTAuth::hasPermission([38,39])) return true;
        else throw new ContabiliumException('UNAUTHORIZED');
    }

    public function filter(ConceptParameterRequest $request){
        $concepts = $this->concept->filter($request->query());
        return new ConceptCollection($concepts);
    }
    
    public function destroy(ConceptParameterRequest $request, $concept){
            $concept = $this->concept->deleteConcept($concept);
            return response()->json(null, 200);
    }
    
    public function show(ConceptParameterRequest $request, $concept){
        $concept = $this->concept->getConcept($concept);
        return new ConceptResource($concept);
    }

    public function changeTypeConcept(ConceptRequest $request, $concept, $type){
        if($type === "C"){
            $formRequest = app()->make(ComboRequest::class);    
            $result = $this->combo->update($formRequest->all(), $concept);
        }
        
        if($type === "S"){
            $formRequest = app()->make(ServiceRequest::class);
            $result = $this->service->update($formRequest->all(), $concept);
        }

        if($type === "P"){
            $formRequest = app()->make(ProductRequest::class);
            $result = $this->product->update($formRequest->all(), $concept);    
        }

        return response()->json($result, 201);
    }

}
