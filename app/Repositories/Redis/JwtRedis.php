<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Http\Services\JwtService;

class JwtRedis
{

    const PREFIX_JWT = "jwt_";

    /**
     * Redis Client
     *
     * @var Redis
     */
    protected $redisClient = null;

    public function __construct(string $userCountry)
    {
        $this->redisClient = Redis::connection($userCountry);
    }

    public function storeJwt(string $jwt, int $userId, int $ttl = JwtService::TTL_JWT) : void
    {
        $this->redisClient->set(self::PREFIX_JWT . $jwt, $userId);
        $this->redisClient->expire(self::PREFIX_JWT . $jwt, $ttl);
    }

    public function existJwt(string $jwt) : bool
    {
        return $this->redisClient->exists(self::PREFIX_JWT . $jwt);
    }

    public function getJwtUserId(string $jwt)
    {
        return $this->redisClient->get(self::PREFIX_JWT . $jwt);
    }

    public function deleteJwt(string $jwt) : void
    {
        if ($this->redisClient->exists(self::PREFIX_JWT . $jwt)) {
            $this->redisClient->del(self::PREFIX_JWT . $jwt);
        }
    }

    public function addNotificationToQueue(string $key, string $value) {
        $this->redisClient->sadd($key, $value);
    }

}