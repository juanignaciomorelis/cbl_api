<?php
namespace App\Providers\Addons;

use Exception;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;

class Transactions{
    
    public function __construct(public $db = null){
        $this->db = DB::connection(JWTAuth::country());
    }

    public function startTransactions(){
        $this->db->beginTransaction();
    }

    public function checkTransactions(){
        $transactions = $this->db->transactionLevel();
        if($transactions > 0) throw new ContabiliumException('TRANSACTION_RUNNING');
    }

    public function transaction($finish = false, $break = false){
        $transactions = $this->db->transactionLevel();
        if($break) $this->kill();
        if($transactions == 0 && !$finish) $this->startTransactions();
        if($transactions == 1 && $finish) $this->finish();
        if($transactions > 1) {
            $this->kill();
            throw new ContabiliumException('TOO_MANY_TRANSACTIONS');
        }
    }

    public function finish(){
        $this->db->commit();
    }

    public function kill(){
        if($this->db->transactionLevel() > 0)
            $this->db->rollback();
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
            return $this->db->statement($procedure, $payload);
        }catch(Exception $e){
            $this->kill();
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }

    public function selectProcedure($procedure, $payload){
        try{
            return $this->db->statement($procedure, $payload);
        }catch(Exception $e){
            $this->kill();
            throw new ContabiliumException('SQL_FAILED', $e->getMessage());
        }
    }
}