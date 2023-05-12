<?php

namespace App\Repositories\Mssql;

use App\Models\Bank;
use App\Models\BankAccountPlan;
use App\Models\Currency;
use App\Models\SaleCondition;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class EntitiesRepository extends Bank{

    //public function __construct(){parent::__construct();}    

    public function getEntities() {
        
        $entities = Bank::get();

        return $entities;
        
    }
    
    public function getEntity($id){
        
        $entitiy = Bank::where('IDBanco', $id)->first();

        return $entitiy;

    }
    
    public function getAccountNumber($baseBankId, $accountName, $id) {

        $account = Bank::where('IDBancoBase', $baseBankId)
                ->where('NroCuenta', $accountName)
                ->where('IDBanco', '<>', $id)
                ->first();

        return $account;
        
    }
    
    public function getAccountPlan($accountPlanId) {

        $account = BankAccountPlan::where('IDPlanDeCuenta', $accountPlanId)->first();

        return $account;
        
    }
    
    public function getActiveCurrency($currencyId) {
        
        //TODO: este metodo debe ser agregado dentro del modulo de monedas una vez mergeado
        $currency = Currency::where('IDMoneda', $currencyId)->first();
        
        return $currency;
    }
    
    public function getSalesConditions($id) {

        $condition = SaleCondition::where('IDBanco', $id)->where('Activa', 1)->first();
        
        return $condition;
        
    }
    
    public function storeEntity($entity) {
        
        try {
            
            $entity = Bank::create([
                'IDUsuario' => JWTAuth::id(), //ID del usuario via JWT
                'NroCuenta' => $entity->accountName,
                'Activo' => $entity->enabled,
                'FechaAlta' => Carbon::now()->toDateTimeString(),
                'SaldoInicial' => $entity->initialBalance,
                'IDBancoBase' => $entity->baseBankId,
                'Ejecutivo' => $entity->executive,
                'Direccion' => $entity->address,
                'Telefono' => $entity->phone,
                'Email' => $entity->email,
                'Observaciones' => $entity->observations,
                'Tipo' => $entity->type,
                //'IDBanco' => '', //Autoincremental?
                'TipoTarjeta' => null,
                'IDMoneda' => $entity->currencyId,
                'SaldoActual' => $entity->actualBalance,
                'EstadoModificadoPor' => null,
                'FechaBaja' => null
            ]);
            
            return true;
            
        } catch (Exception $ex) {
            Log::info('storeEntity_code_error', $ex); //Guarda informacion en el LOG
            return false;
        }
        
    }
    
    public function updateEntity($id, $request) {

        try {
            $entity = $this->getEntity($id);
        
            $entity->IDBancoBase = $request->baseBankId;
            $entity->IDMoneda = $request->currencyId;
            $entity->Activo = $request->enabled;
            $entity->NroCuenta = $request->accountName;
            $entity->SaldoInicial = $request->initialBalance;
            $entity->Ejecutivo = $request->executive;
            $entity->Direccion = $request->address;
            $entity->Telefono = $request->phone;
            $entity->Email = $request->email;
            $entity->Observaciones = $request->observations;
            $entity->Tipo = $request->type;
            $entity->SaldoActual = $request->actualBalance;
            $entity->EstadoModificadoPor = JWTAuth::user()->Email;            
            $entity->FechaBaja = ($request->enabled && $request->enabled != $entity->Activo) ? null:Carbon::now()->toDateTimeString();
            $entity->save();

            //Plan de cuenta
            if (!is_null($request->accountPlanId)) {
                $accountPlan = $this->repository->getAccountPlan($id);
                $accountPlan->IDPlanDeCuenta = $request->accountPlanId;
                $accountPlan->save();
            }

            return true;
            
        } catch (Exception $ex) {
            Log::info('updateEntity_code_error', $ex); //Guarda informacion en el LOG
            return false;
        }

    }

}