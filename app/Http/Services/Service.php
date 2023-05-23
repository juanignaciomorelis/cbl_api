<?php
namespace App\Http\Services;

use Exception;
use App\Exceptions\ContabiliumException;

class Service{

    protected function createSql($model, $payload){
        try{
            return $model->create($payload);
        }catch(Exception $e){
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }
    
}