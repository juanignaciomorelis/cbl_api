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
            
            if (is_null($entity)) { //No existe la entidad
                throw new ContabiliumException('ENTITY_NOT_FOUND');
            }
            
            return response()->json($entity, 200);
            
        } catch (Exception $ex) {
            Log::info('getEntity_code_error', $ex); //Guarda informacion en el LOG
            return response()->json(['code' => 'badrequest', 'message' => 'Internal message error.'], 400);
        }
        
    }
    
    public function store(Request $request) {
        
        //Metodo que guarda una entidad
        $validated = $request->validate([
            'id'             => ['required', 'integer'],
            'baseBankId'     => ['required', 'integer'],
            'currencyId'     => ['required', 'integer'],
            'accountPlanId'  => ['required', 'integer'],
            'enabled'        => ['required', 'boolean'],
            'accountName'    => ['required', 'string'],
            'initialBalance' => ['required', 'integer'],
            'executive'      => ['nullable', 'string'],
            'address'        => ['nullable', 'string'],
            'phone'          => ['nullable', 'string'],
            'email'          => ['nullable', 'string'],
            'observations'   => ['nullable', 'string'],
            'type'           => ['nullable', 'string'],
            'actualBalance'  => ['required'] //float?
        ]);
        
        $entity = $this->entityService->storeEntity($request);
        
        if ($entity == 'accountNumber') {
            return response()->json('El numero/nombre de cuenta ingresado ya se encuentra registrado.', 302);
        }
        
        if ($entity == 'accountName') {
            return response()->json('La cuenta contable seleccionada ya se encuentra asociada a otra entidad.', 302);
        }
        
        if ($entity == 'activeCurrency') {
            return response()->json('La moneda de la entidad se encuentra deshabilitada.', 400);
        }
        
        if ($entity) {
            return response()->json('', 200);
        } else {
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }
        
    }
    
}