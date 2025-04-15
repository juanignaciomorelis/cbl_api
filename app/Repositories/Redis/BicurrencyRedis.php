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

    public function rpush($userId, $country, $email)
    {
        return $this->redis->rpush(self::BICURRENCY_KEY, json_encode(
                [
                    'userid' => $userId,
                    'country' => $country,
                    'email' => $email
                ]
        ));
    }

    public function lrange()
    {
        return $this->redis->lRange(self::BICURRENCY_KEY, 0, -1);
    }
}