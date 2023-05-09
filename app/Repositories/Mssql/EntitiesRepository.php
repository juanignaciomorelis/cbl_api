<?php

namespace App\Repositories\Mssql;

use App\Models\Bank;
use App\Models\BankAccountPlan;
use App\Models\Currency;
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
    
    public function getAccountNumber($baseBankId, $accountName) {

        $account = Bank::where('IDBancoBase', $baseBankId)->where('NroCuenta', $accountName)->first();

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

}