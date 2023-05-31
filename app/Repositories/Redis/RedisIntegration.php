<?php
namespace App\Repositories\Redis;

use App\Contracts\RedisConnection;
use Illuminate\Support\Facades\Redis;
use App\Providers\Addons\Facades\JWTAuth;

class RedisIntegration implements RedisConnection{

    public $connection;

    public function getConnection($country = null){
        $this->connection = Redis::connection($country ?? JWTAuth::country());
    }
}