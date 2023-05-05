<?php

namespace App\Http\Controllers;

use App\Http\Services\EntityService;
use Illuminate\Http\Request;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;

class EntitiesController extends Controller
{
    public function __construct(private EntityService $entityService) {
        if(!JWTAuth::hasRole(3)) throw new ContabiliumException('UNAUTHORIZED'); //Permisos para tesoreria
    }
    
    //Verificar que el usuario tenga permiso para tesoreria
    
    public function index() {

        //Metodo que devuelve entidades vinculadas a un usuario
        
        try{
            $entities = $this->entityService->getEntities();
            
            return response()->json($entities, 200);
        } catch (Exception $ex) {

        }
        
    }
    
    public function show(int $id) {

        //Metodo que devuelve una entidad
        
        try{
            $entity = $this->entityService->getEntity($id);
            
            return response()->json($entity, 200);
        } catch (Exception $ex) {

        }
        
    }
}