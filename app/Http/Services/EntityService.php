<?php

namespace App\Http\Services;

use App\Repositories\Mssql\EntitiesRepository;
use App\Exceptions\ContabiliumException;
use App\Exceptions\ContabiliumValidatorException;

class EntityService{

    public function __construct(public EntitiesRepository $repository){}
    
    public function getEntities() {
        
        $entities = $this->repository->getEntities();

        $entities_count = $entities->count();

        foreach ($entities as $entity) {

            $entity->delete = ($entities_count > 1) ? $this->validateEntityDestroy($entity->IDBanco):false;

            $result[] = $this->mapEntities($entity);
            
        }

        return array('data' => $result, 'meta' => array());

    }
    
    public function getEntity($id) {

        $entity = $this->repository->getEntity($id);
        
        if (is_null($entity)) { //No existe la entidad
            throw new ContabiliumException('ENTITY_NOT_FOUND');
        }
        
        return $this->mapEntity($entity);

    }
    
    public function storeEntity($entity, $useCorporatePlan) {

        $validate = $this->validateEntity($entity, $useCorporatePlan);
        
        if ($validate) {

            $entityCreated = $this->repository->storeEntity($entity);

            //Crea plan de cuenta en caso de tenerlo activo
            if ($entityCreated && $useCorporatePlan) {
                $accountPlanCreate = $this->createBankAccount($entityCreated->IDBanco, $entity->accountPlanId);  
            }
            
            if ($entityCreated) {
                return $entityCreated;
            } else {
                return false;
            }
            
        }                
        
    }
    
    public function updateEntity($id, $entity, $useCorporatePlan) {
        
        $validate = $this->validateEntity($entity, $useCorporatePlan, $id);
        
        if ($validate) {
            
            $entityUpdate = $this->repository->updateEntity($id, $entity);
            
            //Crea plan de cuenta en caso de tenerlo activo
            if ($entityUpdate && $entity->enabled) {
                $accountPlanCreate = $this->createBankAccount($entityUpdate->IDBanco, $entity->accountPlanId);  
            }
            
            if ($entityUpdate && $accountPlanCreate) {
                return true;
            } else {
                return false;
            } 
            
        }
        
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

    private function mapEntity($entity) {
        
        //Metodo que mapea el array de entidad
        $result['id'] = $entity->IDBanco;
        $result['baseBankId'] = $entity->IDBancoBase;
        $result['currencyId'] = $entity->IDMoneda;
        $result['accountPlanId'] = ($this->repository->getBankAccountPlan(null, $entity->IDBanco)->IDPlanDeCuenta ?? null);
        $result['enabled'] = $entity->Activo;
        $result['accountName'] = $entity->NroCuenta;
        $result['initialBalance'] = $entity->SaldoInicial;
        $result['executive'] = ($entity->Ejecutivo) ? $entity->Ejecutivo:"";
        $result['address'] = ($entity->Direccion) ? $entity->Direccion:"";
        $result['phone'] = ($entity->Telefono) ? $entity->Telefono:"";
        $result['email'] = ($entity->Email) ? $entity->Email:"";
        $result['observations'] = ($entity->Observaciones) ? $entity->Observaciones:"";
        $result['type'] = $entity->Tipo;
        $result['actualBalance'] = $entity->SaldoActual;
            
        return $result;
        
    }

    private function mapEntities($entity) {
        
        //Metodo que mapea el array de entidades
        $result['id'] = $entity->IDBanco;
        $result['type'] = $entity->Tipo;
        $result['financialInstitution'] = $entity->Nombre;
        $result['enabled'] = $entity->Activo;
        $result['accountName'] = $entity->NroCuenta;
        $result['currencySymbol'] = $this->repository->getCurrencySimbol($entity->IDMoneda)->CodigoMoneda;
        $result['currentBalance'] = $entity->SaldoActual;
        $result['delete'] = $entity->delete;
        
        return $result;
        
    }

    private function validateEntity($entity, $useCorporatePlan, $id = null) {

        //Validaciones

        //Valida si existe el banco seleccionado
        if (!$this->repository->getBaseBank($entity->baseBankId)) {
            throw new ContabiliumException('BANK_SELECTED_NOT_FOUND');
        }
        
        //Valida la moneda activa
        if (!$this->repository->getActiveCurrency($entity->currencyId)) {
            throw new ContabiliumException('ENTITY_CURRENCY_DISABLED');
        }
        
        //Valida si tiene accountPlan y esta relacionado al usuario
        if ($useCorporatePlan && $entity->accountPlanId) {
            if ($this->getAccountPlan($entity->accountPlanId)) {
                throw new ContabiliumException('ACCOUNTPLAN_NOT_ASSOCIATED_USER');
            }
        }

        //Valida numero/nombre de cuenta asociado
        if ($this->repository->getAccountNumber($entity->baseBankId, $entity->accountName, $id)) {
            throw new ContabiliumException('ACCOUNTNAME_ALREADY_REGISTERED');
        }

        //Valida Plan de cuenta asociado
        if ($useCorporatePlan && $entity->accountPlanId) {
            if ($this->findBankAccountPlan($entity->accountPlanId, $id)) {
                throw new ContabiliumException('ACCOUNTPLAN_ALREADY_ASSOCIATED');
            }
        }

        //Valida si tiene condiciones de ventas asociadas
        if (!is_null($id)) {
            if ($this->findSalesConditions($id, $entity->enabled)) {
                throw new ContabiliumException('SALESCONDITION_ASSOCIATED');
            }
        }

        return true;
 
    }
    
    private function validateEntityDestroy($id, $delete = false) {

        //Validaciones
        $bankingExpenses = ($this->repository->getBankingExpenses($id)) ? true:false;
        $bankDetail = ($this->repository->getBankDetail($id)) ? true:false;
        $paymentMethods = ($this->repository->getPaymentMethod($id)) ? true:false;
        $collectionPayment = ($this->repository->getCollectionPaymentMethod($id)) ? true:false;
        $salesConditions = ($this->repository->getSalesConditions($id, true)) ? true:false;        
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
        }

    }
    
    private function getAccountPlan($accountPlanId) {
        
        $accountPlan = $this->repository->getAccountPlan($accountPlanId, $this->repository->getConfigAccountPlan()->IDCtaBancos);
        
        return (!$accountPlan) ? true:false;

    }
        
    private function findBankAccountPlan($accountPlanId, $id) {

        $accountPlan = $this->repository->getBankAccountPlan($accountPlanId, $id);

        return ($accountPlan) ? true:false;
        
    }
    
    private function findSalesConditions($id, $enabled) {
        
        $bank = $this->repository->getEntity($id);

        $condition = $this->repository->getSalesConditions($id);

        return (!$enabled && $bank->Activo && !is_null($condition)) ? true:false;
        
    }
    
    private function createBankAccount($id, $accountPlanId) {

        $getBankAccountPlan = $this->repository->getBankAccountPlan(null, $id);

        if ($getBankAccountPlan == null || !is_null($accountPlanId)) {
            
            //Validaciones
            $config = $this->repository->getConfigAccountPlan();

            if (is_null($config)) {
                throw new ContabiliumException('ACCOUNTPLAN_NOT_EXIST');
            }
            
            $bank = $this->repository->getEntity($id);

            if (is_null($bank)) {
                throw new ContabiliumException('USERBANK_NOT_EXIST');
            }
            
            $accountPlan = $this->repository->getAccountPlan($config->IDCtaBancos);

            if (is_null($accountPlan)) {
                throw new ContabiliumException('USERACOOUNTPLAN_NOT_EXIST');
            }
            
            $maxCode = $this->repository->getMaxCodePCxIDPadre($accountPlan->IDPlanDeCuenta);

            if (is_null($maxCode)) {
                throw new ContabiliumException('BANKPARENT_INCORRECT');
            }
            
            $baseBank = $this->repository->getBaseBank($bank->IDBancoBase);
            
            $accountName = "Cta cte banco " . $baseBank->Nombre;
            
            if ($maxCode->Puntos) {
                $code = $accountPlan->Codigo . '.' . ($maxCode->Numero + 1);
            } else {
                $code = ($maxCode->Numero + 1);
            }
            
            if (is_null($accountPlanId)) {

                $entity = [];
                $entity['Nombre'] = $accountName;
                $entity['Codigo'] = $code;
                $entity['IDPadre'] = $accountPlan->IDPlanDeCuenta;
                $entity['AdminiteAsientoManual'] = true;
                $entity['TipoDeCuenta'] = 'ACTIVO';
                
                $this->repository->storeAccountPlan($entity);
                
            } else {
                $entity = $this->repository->getAccountPlan($accountPlanId);
            }
            
            if (is_null($getBankAccountPlan)) {

                $bankAccountPlan = [];
                $bankAccountPlan['IDBanco'] = $id;
                $bankAccountPlan['IDPlanDeCuenta'] = $accountPlanId;
                
                $this->repository->storeBankAccountPlan($bankAccountPlan);
                
            } else {
                $this->repository->storeAccountPlan($entity);
            }
            
            return true;
            
        }
        
    }
    
}