<?php

namespace App\Http\Services;

use App\Repositories\Mssql\BankRepository;

class BankService{

    public function __construct(public BankRepository $repository){}

    public function getBanks() {
        $banks = $this->repository->getBanks();
        $result = [];

        foreach ($banks as $bank) {
            $result[] = ['id' => $bank->IDBancoBase,
                         'name' => $bank->Nombre];
        }
        
        return $result;
    }
    
}