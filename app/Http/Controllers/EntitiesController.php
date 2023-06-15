<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\EntityService;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\EntityRequest;

class EntitiesController extends Controller
{
    public function __construct(private EntityService $entityService) {
        if(!JWTAuth::hasRole(3)) throw new ContabiliumException('UNAUTHORIZED'); //Permisos para tesoreria
    }
        
    public function index() {

        //Metodo que devuelve entidades vinculadas al usuario logueado
        
        try{
            $entities = $this->entityService->getEntities();
            return response()->json($entities, 200);
        } catch (Exception $ex) {
            Log::info('getEntities_code_error', $ex); //Guarda informacion en el LOG
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function show(EntityRequest $request, int $id) {

        //Metodo que devuelve una entidad
        
        try{
            $entity = $this->entityService->getEntity($id);
            
            return response()->json($entity, 200);
            
        } catch (Exception $ex) {
            Log::info('getEntity_code_error', $ex); //Guarda informacion en el LOG
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function store(EntityRequest $request) {
        
        //Metodo que guarda una entidad
        
        $entity = $this->entityService->storeEntity($request, JWTAuth::accountPlan());

        if ($entity) {
            return response()->json(['id' => $entity->IDBanco], 201);
        } else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function update(EntityRequest $request, int $id) {
        
        //Metodo que actualiza una entidad
        
        $entity = $this->entityService->updateEntity($id, $request, JWTAuth::accountPlan());
        
        if ($entity) {
            return response()->json('', 204);
        } else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function destroy(EntityRequest $request, int $id) {

        //Metodo que elimina una entidad
        
        $entity = $this->entityService->destroyEntity($id);
        
        if ($entity) {
            return response()->json('', 204);
        } else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
     
}