<?php
namespace App\Providers\Addons;

use Exception;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ContabiliumException;

class Transactions{
    
    public function startTransactions(){
        DB::beginTransaction();
    }

    public function checkTransactions(){
        $transactions = DB::transactionLevel();
        if($transactions > 0) throw new ContabiliumException('TRANSACTION_RUNNING');
    }

    public function transaction($finish = false, $break = false){
        $transactions = DB::transactionLevel();
        if($break) $this->kill();
        if($transactions == 0 && !$finish) $this->startTransactions();
        if($transactions == 1 && $finish) $this->finish();
        if($transactions > 1) {
            $this->kill();
            throw new ContabiliumException('TOO_MANY_TRANSACTIONS');
        }
    }

    public function finish(){
        DB::commit();
    }

    public function kill(){
        if(DB::transactionLevel() > 0)
            DB::rollback();
    }

    public function createSql($entity, array $payload){
        try{
            return $entity->create($payload);
        }catch(Exception $e){
            $this->kill();
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }

    public function updateSql($entity){
        try{
            //$entity->setConnection(JWTAuth::country());
            return $entity->save();
        }catch(Exception $e){
            $this->kill();
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }

    public function runProcedure($procedure, $payload){
        try{
            return DB::statement($procedure, $payload);
        }catch(Exception $e){
            $this->kill();
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }

    public function selectProcedure($procedure, $payload){
        try{
            return DB::statement($procedure, $payload);
        }catch(Exception $e){
            $this->kill();
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }
}