<?php
namespace App\Traits;

use Exception;
use App\Exceptions\ContabiliumException;

trait CrudTrait{

    public function createModel($model, $payload){

        try{
            return $model->create($payload);
        }catch(Exception $e){
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }

    }

}