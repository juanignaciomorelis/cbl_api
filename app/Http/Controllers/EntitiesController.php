<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Services\EntityService;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;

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
            return response()->json(['code' => 'badrequest', 'message' => 'Internal message error.'], 400);
        }
        
    }
    
    public function show(int $id) {

        //Metodo que devuelve una entidad
        
        try{
            $entity = $this->entityService->getEntity($id);
            return response()->json($entity, 200);
        } catch (Exception $ex) {
            Log::info('getEntity_code_error', $ex); //Guarda informacion en el LOG
            return response()->json(['code' => 'badrequest', 'message' => 'Internal message error.'], 400);
        }
        
    }
}