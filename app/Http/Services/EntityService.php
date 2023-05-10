<?php

namespace App\Http\Services;

use App\Repositories\Mssql\EntitiesRepository;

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
            return null;
        }
        
        return $this->map($entity);

    }
    
    public function storeEntity($entity) {
                
        //Validaciones
        $accountNumb = $this->findAccountNumber($entity->baseBankId, $entity->accountName); //Busca numero/nombre de cuenta asociado
        $accountPlan = $this->findAccountPlan($entity->accountPlanId); //Busca Plan de cuenta asociado
        $actCurrency = $this->activeCurrency($entity->currencyId); //Busca la moneda activa
        
        if ($accountNumb) {
            return 'accountNumber';
        }
        
        if ($accountPlan) {
            return 'accountName';
        }
        
        if (!$actCurrency) {
            return 'activeCurrency';
        }
                
        return $this->repository->storeEntity($entity);

    }
    
    public function updateEntity($id, $entity) {
        dd($id, $entity);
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
    
    private function findAccountNumber($baseBankId, $accountName) {
        
        $accountNumber = $this->repository->getAccountNumber($baseBankId, $accountName);
        
        $result = (!is_null($accountNumber)) ? true:false;
        
        return $result;
        
    }
    
    private function findAccountPlan($accountPlanId) {
        
        $accountPlan = $this->repository->getAccountPlan($accountPlanId);

        $result = (!is_null($accountPlan)) ? true:false;

        return $result;
    }
    
    private function activeCurrency($currencyId) {
        
        $accountPlan = $this->repository->getActiveCurrency($currencyId);

        $result = (!is_null($accountPlan)) ? true:false;

        return $result;
    }
    
}