<?php

namespace App\Repositories\Mssql;

use App\Models\Bank;
use App\Models\BankAccountPlan;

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
    
    public function getAccountPlan($idBank) {
        
        $account = BankAccountPlan::where('IDBanco', $idBank)->first();

        return $account;
        
    }

}