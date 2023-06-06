<?php
namespace App\Http\Services;

use Exception;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\Transactions;

class Service{

    public function transactionOn(){
        Transactions::transaction();   
    }

    public function commit(){
        Transactions::transaction(finish: true);
    }

    protected function createSql($model, $payload){
        try{
            return $model->create($payload);
        }catch(Exception $e){
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }

    public function checkErrors($errors){
        if(count($errors) > 0)
            throw new ContabiliumException($errors);
    }
}