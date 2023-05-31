<?php

namespace App\Http\Services;

use App\Repositories\Mssql\EntitiesRepository;
use App\Exceptions\ContabiliumException;

class EntityService{

    public function __construct(public EntitiesRepository $repository){}
    
    public function getEntities() {
        
        $entities = $this->repository->getEntities();

        foreach ($entities as $entity) {

            $entity->delete = ($entity->count() > 1) ? $this->validateEntityDestroy($entity):false;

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
    
    public function storeEntity($entity) {

        $validate = $this->validateEntity($entity);
        
        if ($validate) {
            
            $entityCreated = $this->repository->storeEntity($entity);

            //Crea plan de cuenta en caso de tenerlo activo
            if ($entityCreated && $entity->enabled) {
                $accountPlanCreate = $this->createBankAccount($entityCreated->IDBanco, $entity->accountPlanId);  
            }
            
            if ($entityCreated && $accountPlanCreate) {
                return $entityCreated;
            } else {
                return false;
            }
            
        }                
        
    }
    
    public function updateEntity($id, $entity) {
        
        $validate = $this->validateEntity($entity, $id);
        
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
    
    private function mapEntity($entity) {
        
        //Metodo que mapea el array de entidad
        $result['id'] = $entity->IDBanco;
        $result['baseBankId'] = $entity->IDBancoBase;
        $result['currencyId'] = $entity->IDMoneda;
        $result['accountPlanId'] = ($this->repository->getBankAccountPlan($entity->IDBanco)->IDPlanDeCuenta ?? null);
        $result['enabled'] = $entity->Activo;
        $result['accountName'] = $entity->NroCuenta;
        $result['initialBalance'] = $entity->SaldoInicial;
        $result['executive'] = $entity->Ejecutivo;
        $result['address'] = $entity->Direccion;
        $result['phone'] = $entity->Telefono;
        $result['email'] = $entity->Email;
        $result['observations'] = $entity->Observaciones;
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
    
    private function validateEntity($entity, $id = null) {

        //Validaciones

        $accountNumb = ($this->repository->getAccountNumber($entity->baseBankId, $entity->accountName, $id)) ? true:false; //Busca numero/nombre de cuenta asociado
        $accountPlan = ($entity->enabled && isset($entity->accountPlanId)) ? $this->findAccountPlan($entity->accountPlanId, $id):false; //Busca Plan de cuenta asociado
        $actCurrency = ($this->repository->getActiveCurrency($entity->currencyId)) ? true:false; //Busca la moneda activa
        $salesConditions = (!is_null($id)) ? $this->findSalesConditions($id, $entity->enabled):false; //Busca si tiene condiciones de ventas asociadas

        if ($accountNumb) {
            throw new ContabiliumException('ACCOUNTNAME_ALREADY_REGISTERED');
        }
        
        if ($accountPlan) {
            throw new ContabiliumException('ACCOUNTPLAN_ALREADY_ASSOCIATED');
        }
        
        if (!$actCurrency) {
            throw new ContabiliumException('ENTITYCURRENCY_DISABLED');
        }
        
        if ($salesConditions) {
            throw new ContabiliumException('SALESCONDITION_ASSOCIATED');
        }
        
        return true;
        
    }
    
    private function validateEntityDestroy($entity) {

        //Validaciones
        $bankingExpenses = ($this->repository->getBankingExpenses($entity->IDBanco)) ? true:false;
        $bankDetail = ($this->repository->getBankDetail($entity->IDBanco)) ? true:false;
        $paymentMethods = ($this->repository->getPaymentMethod($entity->IDBanco)) ? true:false;
        $collectionPayment = ($this->repository->getCollectionPaymentMethod($entity->IDBanco)) ? true:false;
        $salesConditions = ($this->repository->getSalesConditions($entity->IDBanco, true)) ? true:false;        
        $accountPlan = $this->repository->getBankAccountPlan(null, $entity->IDBanco);
        $seatDetail = false;
        
        if ($accountPlan) {
            $seatDetail = ($this->repository->getSeatDetail($accountPlan->IDPlanDeCuenta)) ? true:false;
        }

        if ($bankingExpenses ||$bankDetail || $paymentMethods || $collectionPayment || $salesConditions || $seatDetail) {
            return false;
        } else {
            return true;
        }

    }
        
    private function findAccountPlan($accountPlanId, $id) {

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