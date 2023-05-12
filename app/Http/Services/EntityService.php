<?php

namespace App\Http\Services;

use App\Repositories\Mssql\EntitiesRepository;
use App\Exceptions\ContabiliumException;

class EntityService{

    public function __construct(public EntitiesRepository $repository){}
    
    public function getEntities() {
        
        $entities = $this->repository->getEntities();
        
        foreach ($entities as $entity) {
            $result[] = $this->map($entity);
        }
        
        return $result;
        
    }
    
    public function getEntity($id) {

        $entity = $this->repository->getEntity($id);
        
        if (is_null($entity)) { //No existe la entidad
            throw new ContabiliumException('ENTITY_NOT_FOUND');
        }
        
        return $this->map($entity);

    }
    
    public function storeEntity($entity) {
        
        $validate = $this->validateEntity($entity);
        
        if ($validate) {
            return $this->repository->storeEntity($entity);
        }                
        
    }
    
    public function updateEntity($id, $request) {
        
        $validate = $this->validateEntity($request, $id);
        
        if ($validate) {
            return $this->repository->updateEntity($id, $request);
        }
        
    }
    
    private function map($entity) {
        
        //Metodo que mapea el array de entidades
        
        $result['id'] = $entity->IDBanco;
        $result['baseBankId'] = $entity->IDBancoBase;
        $result['currencyId'] = $entity->IDMoneda;
        $result['accountPlanId'] = ($this->repository->getAccountPlan($entity->IDBanco)->IDPlanDeCuenta ?? null);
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
    
    private function validateEntity($entity, $id = null) {

        //Validaciones

        $accountNumb = $this->findAccountNumber($entity->baseBankId, $entity->accountName, $id); //Busca numero/nombre de cuenta asociado
        $accountPlan = $this->findAccountPlan($entity->accountPlanId); //Busca Plan de cuenta asociado
        $actCurrency = $this->findActiveCurrency($entity->currencyId); //Busca la moneda activa
        $salesConditions = $this->findSalesConditions($id, $entity->enabled); //Busca si tiene condiciones de ventas asociadas

        if ($accountNumb) {
            throw new ContabiliumException('ACCOUNTNUMBER_ALREADY_REGISTERED');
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
    
    private function findAccountNumber($baseBankId, $accountName, $id) {
        
        $accountNumber = $this->repository->getAccountNumber($baseBankId, $accountName, $id);

        $result = (!is_null($accountNumber)) ? true:false;
        
        return $result;
        
    }
    
    private function findAccountPlan($accountPlanId) {
        
        $accountPlan = $this->repository->getAccountPlan($accountPlanId);

        $result = (!is_null($accountPlan)) ? true:false;

        return $result;
    }
    
    private function findActiveCurrency($currencyId) {
        
        $actCurrency = $this->repository->getActiveCurrency($currencyId);

        $result = (!is_null($actCurrency)) ? true:false;

        return $result;
        
    }
    
    private function findSalesConditions($id, $enabled) {
        
        $bank = $this->repository->getEntity($id);

        $condition = $this->repository->getSalesConditions($id);

        $result = (!$enabled && $bank->Activo && !is_null($condition)) ? true:false;

        return $result;
        
    }
    
}