<?php

namespace App\Repositories\Mssql;

use App\Models\Bank;
use App\Models\BaseBank;
use App\Models\AccountPlan;
use App\Models\BankAccountPlan;
use App\Models\Currency;
use App\Models\SaleCondition;
use App\Models\ConfigAccountPlan;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class EntitiesRepository extends Bank{

    //public function __construct(){parent::__construct();}    

    public function getEntities() {
        
        //TODO: este metodo debe ser agregado dentro del modulo de bancos
        $entities = Bank::get();

        return $entities;
        
    }
    
    public function getEntity($id){
        
        //TODO: este metodo debe ser agregado dentro del modulo de bancos
        $entitiy = Bank::where('IDBanco', $id)->first();

        return $entitiy;

    }
    
    public function getAccountNumber($baseBankId, $accountName, $id) {

        //TODO: este metodo debe ser agregado dentro del modulo de bancos
        $account = Bank::where('IDBancoBase', $baseBankId)
                ->where('NroCuenta', $accountName)
                ->where('IDBanco', '<>', $id)
                ->first();

        return $account;
        
    }
    
    public function getAccountPlan($accountPlanId) {
        
        $account = AccountPlan::where('IDPlanDeCuenta', $accountPlanId)->first();
        
        return $account;
        
    }
    
    public function storeAccountPlan($entity) {
        
        AccountPlan::create([
            'IDUsuario' => JWTAuth::id(),
            'Nombre' => $entity['Nombre'],
            'Codigo' => $entity['Codigo'],
            'IDPadre' => $entity['IDPadre'],
            'AdminiteAsientoManual' => $entity['AdminiteAsientoManual'],
            'TipoDeCuenta' => $entity['TipoDeCuenta'],
            'Excluir' => 0,
            'ExcluirOficial' => 0
        ]);
    }
    
    public function getBankAccountPlan($accountPlanId, $id = null) {

        /*if (is_null($id)) {
            $account = BankAccountPlan::where('IDPlanDeCuenta', $accountPlanId)->first();
        } else if ($accountPlanId && $id) {
            dd($accountPlanId, $id);
            $account = BankAccountPlan::where('IDPlanDeCuenta', $accountPlanId)
                    ->where('IDBanco', '<>', $id)
                    ->first();
        }else {
            $account = BankAccountPlan::where('IDBanco', $id)->first();
        }*/
        
        if (is_null($id)) {
            $account = BankAccountPlan::where('IDPlanDeCuenta', $accountPlanId)->first();
        }
        
        if (is_null($accountPlanId)) {
            $account = BankAccountPlan::where('IDBanco', $id)->first();
        }
        
        if ($accountPlanId && $id) {
            $account = BankAccountPlan::where('IDPlanDeCuenta', $accountPlanId)
                    ->where('IDBanco', '<>', $id)
                    ->first();
        }

        return $account;
        
    }
    
    public function storeBankAccountPlan($bankAccountPlan) {
     
        BankAccountPlan::create([
            'IDBanco' => $bankAccountPlan['IDBanco'],
            'IDPlanDeCuenta' => $bankAccountPlan['IDPlanDeCuenta'],
            'IDUsuario' => JWTAuth::id()
        ]);
        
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
    
    public function getConfigAccountPlan() {
        
        $config = ConfigAccountPlan::first();
        
        return $config;
        
    }
    
    public function getMaxCodePCxIDPadre($accountPlanId) {
                
        $bindings = [ (int)JWTAuth::id(), $accountPlanId ];

        $storeProcedure = DB::select("exec ObtenerMaxCodigoPCxIDPadre ?,?", $bindings);

        return $storeProcedure[0];
        
    }
    
    public function getBaseBank($id) {
        
        //TODO: este metodo debe ser agregado dentro del modulo de bancos
        $baseBank = BaseBank::where('IDBancoBase', $id)->first();
        
        return $baseBank;
        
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
                'TipoTarjeta' => null,
                'IDMoneda' => $entity->currencyId,
                'SaldoActual' => $entity->actualBalance,
                'EstadoModificadoPor' => null,
                'FechaBaja' => null
            ]);
            
            return $entity;
            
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
                $accountPlan = $this->getBankAccountPlan(null, $id);
                $accountPlan->IDPlanDeCuenta = $request->accountPlanId;
                $accountPlan->save();
            }

            return $entity;
            
        } catch (Exception $ex) {
            Log::info('updateEntity_code_error', $ex); //Guarda informacion en el LOG
            return false;
        }

    }

}