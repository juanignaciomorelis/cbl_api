<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\Redis;

class BicurrencyRedis
{
    private $redis;

    const BICURRENCY_KEY = 'cbl_bicurrency_service';

    public function __construct()
    {
        $this->redis = Redis::connection('currencyService');
    }
    
    public function sadd($userId, $country, $email)
    {
        return $this->redis->sadd(self::BICURRENCY_KEY, json_encode(
                [
                    'userid' => $userId,
                    'country' => $country,
                    'email' => $email
                ]
        ));
    }
    
    public function smembers()
    {
        return $this->redis->smembers(self::BICURRENCY_KEY);
    }
}