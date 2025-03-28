<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Providers\Addons\Facades\Transactions;
use Carbon\Carbon;
use Closure;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Service{

    public function __construct(
        public $limit = null
    ){}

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

    public function checkErrors($errors, $isJob = false){
        if(count($errors) > 0){
            if($isJob)
                return new ContabiliumException($errors);
            else
                throw new ContabiliumException($errors);
        }
    }

    public function parseTimestamp($value)
    {
        return Carbon::createFromTimestamp(strtotime($value))
            ->timezone(Config::get('app.timezone'))
            ->toDateTimeString();
    }

    public function defaultLimit($limit = null){
        $limit = $limit ?? config('contabilium.pagination.default');
        $this->maxLimit($limit);
    }

    public function maxLimit($limit){
        $this->limit = $limit > config('contabilium.pagination.max-limit') ? config('contabilium.pagination.max-limit') : $limit;
    }

    /**
     * @throws \Throwable
     */
    protected function handleReceiptTransaction(Closure $callback, Closure $onError = null)
    {
        $conn = DB::connection(JWTAuth::country());
        $conn->beginTransaction();
        $stockModified = false;
        try {
            $result = $callback($stockModified);
            $conn->commit();
            return $result;
        } catch (ContabiliumException $e) {
            if ($onError) {
                $onError($stockModified);
            }
            $conn->rollBack();
            Log::error($e->getMessage(), ['exception' => $e]);
            throw $e;
        } catch (Exception $e) {
            dd($e);
            if ($onError) {
                $onError($stockModified);
            }
            $conn->rollBack();
            Log::error($e->getMessage(), ['exception' => $e]);
            throw new ContabiliumException('INTERNAL_CODE_ERROR', $e->getMessage());
        }
    }
}