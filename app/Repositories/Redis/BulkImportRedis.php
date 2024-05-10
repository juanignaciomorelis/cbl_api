<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Providers\Addons\Facades\JWTAuth;

class BulkImportRedis
{
    const EXPIRED       = "POPUP_PLAN_EXPIRED_";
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
        return $this->redis->exists('job_notify_'.JWTAuth::id());
    }

}
