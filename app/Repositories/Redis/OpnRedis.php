<?php

namespace App\Repositories\Redis;

use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Redis;

class OpnRedis
{
    protected string $key;

    public function __construct()
    {
        $this->key = strtoupper(JWTAuth::country()).'_PRODUCTS_MODIFIED_'.JWTAuth::id();
    }

    public function notifyChange($id){
        return Redis::connection('opn')->lpush($this->key, $id);
    }

}
