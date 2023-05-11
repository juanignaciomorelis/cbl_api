<?php
namespace App\Repositories\Mssql;

use Exception;
use Illuminate\Support\Facades\DB;
use App\Exceptions\ContabiliumException;

class Repository{

        public function startTransactions(){
            DB::beginTransaction();
        }

        public function checkTransactions(){
            $transactions = DB::transactionLevel();
            if($transactions > 0) throw new ContabiliumException('TRANSACTION_RUNNING');
        }

        public function transaction(){
            $transactions = DB::transactionLevel();
            if($transactions == 0) $this->startTransactions();
            if($transactions == 1) $this->finish();
            if($transactions > 1) {
                $this->kill();
                throw new ContabiliumException('TOO_MANY_TRANSACTIONS');
            }
        }

        public function finish(){
            return DB::commit();
        }

        public function kill(){
            return DB::rollback();
        }

        public function createSql($entity, array $payload){
            try{
                $entity->create($payload);
            }catch(Exception $e){
                $this->kill();
                throw new ContabiliumException('SQL_FAILED', $e->getMessage());
            }
        }

        public function updateSql($entity){
            try{
                $entity->save();
            }catch(Exception $e){
                $this->kill();
                throw new ContabiliumException('SQL_FAILED', $e->getMessage());
            }
        }

        public function runProcedure($procedure, $payload){
            try{
                DB::statement($procedure, $payload);
            }catch(Exception $e){
                $this->kill();
                throw new ContabiliumException('SQL_FAILED', $e->getMessage());
            }
        }

        public function selectProcedure($procedure, $payload){
            try{
                DB::statement($procedure, $payload);
            }catch(Exception $e){
                $this->kill();
                throw new ContabiliumException('SQL_FAILED', $e->getMessage());
            }
        }
    }