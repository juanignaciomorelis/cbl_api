<?php

namespace App\Repositories\Mssql;

use App\Models\Bank;
use App\Models\BaseBank;
use App\Models\AccountPlan;
use App\Models\BankAccountPlan;
use App\Models\Currency;
use App\Models\SaleCondition;
use App\Models\ConfigAccountPlan;
use App\Models\BankExpense;
use App\Models\BankDetail;
use App\Models\PaymentMethod;
use App\Models\CollectionPaymentMethod;
use App\Models\Seat;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class EntitiesRepository{

    public function getEntities($queryParams = []) {
        $query = Bank::with(['baseBank', 'currency', 'currency.currencybase']);
        $query->when($queryParams["search"] ?? null, 
            fn($q) => $q->where('NroCuenta', 'like', "%{$queryParams["search"]}%")->orWhereHas('baseBank', 
                fn($w) => $w->where('Nombre', 'like', "%{$queryParams["search"]}%")));
                
        $query->orderBy(BaseBank::select('Nombre')->whereColumn('IDBancoBase', 'Bancos.IDBancoBase')->orderBy('Nombre', 'desc')->orderBy('IDBancoBase', 'asc')->limit(1), 'asc');
        return $query;
    }
    
    public function getEntity($id){
        return Bank::with(['bankAccountPlan'])->find($id);
    }
    
    public function storeEntity($entity) {

        try {
            
            return Bank::create([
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
            /*if (!is_null($request->accountPlanId)) {
                $accountPlan = $this->getBankAccountPlan(null, $id);
                $accountPlan->IDPlanDeCuenta = $request->accountPlanId;
                
                $accountPlan->save();
            }*/

            return $entity;
            
        } catch (Exception $ex) {
            Log::info('updateEntity_code_error', $ex); //Guarda informacion en el LOG
            return false;
        }

    }
    
    public function destroyEntity($entity) {
        return $entity->delete();
    }
    
    public function getAccountNumber($baseBankId, $accountName, $id) {

        //TODO: este metodo debe ser agregado dentro del modulo de bancos
        return Bank::where('IDBancoBase', $baseBankId)
                ->where('NroCuenta', $accountName)
                ->where('IDBanco', '<>', $id)
                ->first();

    }
    
    public function getAccountPlan($accountPlanId, $parentId = null) {
        if(!$parentId)
            return AccountPlan::where('IDPlanDeCuenta', $accountPlanId)->first();

        return AccountPlan::where('IDPlanDeCuenta', $accountPlanId)
            ->where('IDPadre', $parentId)
            ->first();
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
        
        if (!$id) {
            $account = BankAccountPlan::where('IDPlanDeCuenta', $accountPlanId)->first();
        }
        
        if (!$accountPlanId) {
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
        return Currency::where('IDMoneda', $currencyId)->first();
    }
    
    public function getCurrencySimbol($currencyId) {
        //TODO: este metodo debe ser agregado dentro del modulo de monedas una vez mergeado
        return Currency::join('MonedasBase', 'MonedasBase.IDMonedaBase', '=', 'Monedas.IDMonedaBase')
                ->where('IDMoneda', $currencyId)->first();
    }
    
    public function getSalesConditions($id, $delete = false) {

        if ($delete) {
            return SaleCondition::where('IDBanco', $id)->first();
        } else {
            return SaleCondition::where('IDBanco', $id)->where('Activa', 1)->first();
        }

    }
    
    public function getConfigAccountPlan() {
        return ConfigAccountPlan::first();
        
    }
    
    public function getMaxCodePCxIDPadre($accountPlanId) {
                
        $bindings = [(int)JWTAuth::id(), $accountPlanId];

        $storeProcedure = DB::select("exec ObtenerMaxCodigoPCxIDPadre ?,?", $bindings);

        return $storeProcedure[0];
        
    }
    
    public function getBaseBank($id) {
        //TODO: este metodo debe ser agregado dentro del modulo de bancos
        return BaseBank::where('IDBancoBase', $id)->first();  
    }
    
    public function getBankingExpenses($id) {
        return BankExpense::where('IDBanco', $id)->first();
    }
    
    public function getBankDetail($id) {
        return BankDetail::where('IDBanco', $id)->first();
    }
    
    public function getPaymentMethod($id) {
        return PaymentMethod::where('IDBanco', $id)->first();
    }
    
    public function getCollectionPaymentMethod($id) {
        return CollectionPaymentMethod::where('IDBanco', $id)->first();
    }
    
    public function getSeatDetail($idAccountPlan) {

        return Seat::join('AsientoDetalle', 'AsientoDetalle.IDAsiento', '=', 'Asientos.IDAsiento')
                ->where('Asientos.IDUsuario', (int)JWTAuth::id())
                ->where('AsientoDetalle.IDPlanDeCuenta', $idAccountPlan)
                ->first();
        
    }
    
    public function destroyBankAccountPlan($bankAccountPlan) {
        return $bankAccountPlan->delete();
    }

    public function destroyAccountPlan($accountPlan) {
        return $accountPlan->delete(); 
    }
    
}