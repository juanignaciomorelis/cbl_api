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

    public function BulkImportRunning() : bool {
        return $this->redis->exists('job_notify_'. JWTAuth::country() . '_'.JWTAuth::id());
    }

}
