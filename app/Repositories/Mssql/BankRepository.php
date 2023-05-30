<?php

namespace App\Repositories\Mssql;

use App\Models\BaseBank;

class BankRepository extends BaseBank{

    public function __construct(){parent::__construct();}    

    public function getBanks(){
        $banks = BaseBank::where('Activo', 1)->get();
        
        return $banks;
    }

}