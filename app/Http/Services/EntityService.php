<?php
namespace App\Http\Services;

use Exception;
use Carbon\Carbon;
use App\Models\Bank;
use App\Models\BaseBank;
use App\Models\Currency;
use App\Models\AccountPlan;
use App\Models\SaleCondition;
use App\Http\Services\Service;
use App\Models\BankAccountPlan;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\EntitiesRepository;

class EntityService extends Service{

    public function __construct(public EntitiesRepository $repository, public AccountingService $accountingService, private Bank $entity){}
    
    public function getEntities(array $queryParams = []) {
        $this->defaultLimit($queryParams["limit"] ?? null);

        $entities = $this->repository->getEntities($queryParams);
        $entities = $entities->get();
        $entities = $entities->take($this->limit);
        if($queryParams['paginate'] ?? null) return $entities->paginate($this->limit);
        return $entities;
        
    }
    
    public function getEntity($entity) : Bank{

        $entity = $this->repository->getEntity($entity);
        if(!$entity) throw new ContabiliumException('ENTITY_NOT_FOUND');
        return $entity;
    }
    
    public function storeEntity($entity) {
    
        $entity = $this->validateEntity($entity);

        if($idAccountPlan = $entity["IDPlanDeCuenta"] ?? null) unset($entity["IDPlanDeCuenta"]);
        
        $bank = $this->createSql(new Bank, $entity);

        if (JWTAuth::accountPlan()) {
            $accountPlanCreate = $this->accountingService->createBankAccount($bank->IDBanco, $idAccountPlan);  
            if(!$accountPlanCreate) throw new ContabiliumException('ERROR_CREATE_ACCOUNT_PLAN');
        }
            
        return ["id" => $bank->IDBanco]; 
    }
    
    public function updateEntity(array $payload, int $id) {
        
        $bank = Bank::find($id);
        if(!$bank) throw new ContabiliumException("ENTITY_NOT_FOUND");
        
        $validate = $this->validateEntity($payload, $bank, $id);
        
        if($idAccountPlan = $payload["IDPlanDeCuenta"] ?? null) unset($payload["IDPlanDeCuenta"]);

        if($payload['Activo'] && $payload['Activo'] != $bank->Activo){
            $bank->EstadoModificadoPor = JWTAuth::user()->email;
            $bank->FechaBaja = null;
        }else if(!$payload['Activo'] && $payload['Activo'] != $bank->Activo){
            $bank->EstadoModificadoPor = JWTAuth::user()->email;
            $bank->FechaBaja = Carbon::now()->toDateTimeString();
        }
    
        foreach ($payload as $key => $value) {
            if ($bank->{$key} != $value && $bank->isClean($key)) $bank->{$key} = $value;
        }
            
        if (JWTAuth::accountPlan()) {
            $accountPlanCreate = $this->accountingService->createBankAccount($bank->IDBanco, $idAccountPlan);  
            if(!$accountPlanCreate) throw new ContabiliumException('ERROR_CREATE_ACCOUNT_PLAN');
        }

        $bank->save();

        return ["id" => $bank->IDBanco];
    }
    
    public function destroyEntity($id) {
        
        $entity = $this->repository->getEntity($id);

        if (is_null($entity)) { //No existe la entidad
            throw new ContabiliumException('ENTITY_NOT_FOUND');
        }
        
        //Si el usuario solo tiene una entidad asignada no permite el borrado
        $entities = $this->repository->getEntities();
        
        if ($entities->count() <= 1) {
            throw new ContabiliumException('ENTITIES_COUNT_NOT_DELETE');
        }
        
        if ($this->validateEntityDestroy($id, true)) {
            
            $bankAccountPlan = $this->repository->getBankAccountPlan(null, $id);
            
            if ($bankAccountPlan) {
                
                $accountPlan = $this->repository->getAccountPlan($bankAccountPlan->IDPlanDeCuenta);
                
                //todo: aca se puede hacer el rollback
                $this->repository->destroyBankAccountPlan($bankAccountPlan);
                $this->repository->destroyAccountPlan($accountPlan);
            }
            
            $destroy_entity = $this->repository->destroyEntity($entity);
            
            return $destroy_entity;
        }
        
        return false;
        
    }
    /** 
     * @param array $entity  [IDBancoBase, IDMoneda, Activo, NroCuenta, SaldoInicial, Ejecutivo, Direccion, Telefono, Email, Observaciones, Tipo, SaldoActual, IDPlanDeCuenta]
    */
    private function validateEntity(array $entity, $bank = null, $id = null) {
    
        $errors = [];
        
        if(!BaseBank::find($entity["IDBancoBase"])) $errors = [...$errors, 'BANK_SELECTED_NOT_FOUND'];
        if(!Currency::find($entity["IDMoneda"])?->Activa) $errors = [...$errors, 'ENTITY_CURRENCY_DISABLED'];
        if(JWTAuth::accountPlan() && !AccountPlan::find($entity["IDPlanDeCuenta"])) $errors = [...$errors, 'ACCOUNTPLAN_NOT_ASSOCIATED_USER'];
        if(Bank::checkAccount(["IDBancoBase" => $entity["IDBancoBase"], "NroCuenta" => $entity["NroCuenta"], "IDBanco" => $id])->first()) $errors = [...$errors, 'ACCOUNTNAME_ALREADY_REGISTERED'];
        if(JWTAuth::accountPlan() && ($entity["IDPlanDeCuenta"] ?? null) && BankAccountPlan::checkBankAccount(["IDPlanDeCuenta" => $entity["IDPlanDeCuenta"], "IDBanco" => $id])->first()) $errors = [...$errors, 'ACCOUNTPLAN_ALREADY_ASSOCIATED'];
        
        if($id){
            $saleCondition = SaleCondition::where('IDBanco', $id)->where('Activa', 1)->first();

            if(!$entity["Activo"] && $bank->Activo && $saleCondition) $errors = [...$errors, 'SALESCONDITION_ASSOCIATED'];
        }
        
        $entity["IDUsuario"] = JWTAuth::id();
        $entity["SaldoActual"] = (float) $entity["SaldoActual"];

        if($this->checkErrors($errors));

        return $entity;

    }
    
    private function validateEntityDestroy($id, $delete = false) {
/* 
        //Validaciones
       
        $bankAccountPlan = $this->repository->getBankAccountPlan(null, $id);
        $seatDetail = false;
        
        if ($bankAccountPlan) {
            $seatDetail = ($this->repository->getSeatDetail($bankAccountPlan->IDPlanDeCuenta)) ? true:false;
        }
        
        if ($delete && $bankingExpenses) {
            throw new ContabiliumException('ASSOCIATED_BANK_CHARGES');
        }
        
        if ($delete && $bankDetail) {
            throw new ContabiliumException('ASSOCIATED_BANK_DETAILS');
        }
        
        if ($delete && $paymentMethods) {
            throw new ContabiliumException('ASSOCIATED_BANK_PAYMENT');
        }
        
        if ($delete && $collectionPayment) {
            throw new ContabiliumException('ASSOCIATED_BANK_COLLECTIONS');
        }
        
        if ($delete && $salesConditions) {
            throw new ContabiliumException('ASSOCIATED_BANK_AUTOMATIC');
        }
              
        if ($delete && $seatDetail) {
            throw new ContabiliumException('ASSOCIATED_ACCOUNTING_ENTRIES');
        }

        if ($bankingExpenses ||$bankDetail || $paymentMethods || $collectionPayment || $salesConditions || $seatDetail) {
            return false;
        } else {
            return true;
        } */

    }

}