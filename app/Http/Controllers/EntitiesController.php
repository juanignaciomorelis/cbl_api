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
    
    public function show(int $id) {

        //Metodo que devuelve una entidad
        
        try{
            $entity = $this->entityService->getEntity($id);
            
            if (is_null($entity)) { //No existe la entidad
                throw new ContabiliumException('ENTITY_NOT_FOUND');
            }
            
            return response()->json($entity, 200);
            
        } catch (Exception $ex) {
            Log::info('getEntity_code_error', $ex); //Guarda informacion en el LOG
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function store(EntityRequest $request) {
        
        //Metodo que guarda una entidad
        
        $entity = $this->entityService->storeEntity($request);
        
        if ($entity == 'accountNumber') {
            //return response()->json('El numero/nombre de cuenta ingresado ya se encuentra registrado.', 302);
            throw new ContabiliumException('ACCOUNTNUMBER_ALREADY_REGISTERED');
        }
        
        if ($entity == 'accountName') {
            //return response()->json('La cuenta contable seleccionada ya se encuentra asociada a otra entidad.', 302);
            throw new ContabiliumException('ACCOUNTNAME_ALREADY_ASSOCIATED');
        }
        
        if ($entity == 'activeCurrency') {
            //return response()->json('La moneda de la entidad se encuentra deshabilitada.', 400);
            throw new ContabiliumException('ENTITYCURRENCY_DISABLED');
        }
        
        if ($entity) {
            return response()->json('', 200);
        } else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
    public function update(int $id, EntityRequest $request){
        
        //Metodo que actualiza una entidad
        
        $entity = $this->entityService->updateEntity($id, $request);
    }
    
}