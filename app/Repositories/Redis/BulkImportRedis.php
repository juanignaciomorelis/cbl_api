<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\Redis;
use App\Providers\Addons\Facades\JWTAuth;

class BulkImportRedis
{
    /**
     * Redis Client
     *
     * @var Redis
     */
    protected   $redis;

    public function __construct()
    {
        $this->redis  =   Redis::connection(JWTAuth::country());
    }

    public function bulkImportRunning() : bool {
        return $this->redis->exists('job_notify_'. JWTAuth::country() . '_'.JWTAuth::id());
    }

    public function setError() : void {
        $this->redis->hset('job_table_error_'.JWTAuth::country() . '_'.JWTAuth::id(), 'status', 1);
    }

    public function getError() : bool {
        return $this->redis->exists('job_table_error_'.JWTAuth::country() . '_'.JWTAuth::id());
    }

    public function del($redisKey) : void {
        $this->redis->del($redisKey);
    }

    public function getProcessStartDate(){
        return $this->redis->hGet('job_notify_' . JWTAuth::country() . '_' . JWTAuth::id(), 'startDate') ?? now()->format('d-m-Y H:i:s');
    }

}
