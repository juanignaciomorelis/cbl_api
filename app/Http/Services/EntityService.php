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

        return $this->map($entity);

    }
    
    private function map($entity) {
        
        //Metodo que mapea el resultado de entidades
        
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
    
}