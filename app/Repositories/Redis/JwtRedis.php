<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Http\Services\JwtService;

class JwtRedis
{

    const PREFIX_JWT = "jwt_";

    /**
     * User id
     *
     * @var int
     */
    protected $userId;

    /**
     * User JWT Key
     *
     * @var string
     */
    protected $key;

    /**
     * Redis Client
     *
     * @var Redis
     */
    protected $redisClient = null;

    public function __construct(string $userCountry, $userId = null)
    {
        $this->userId = $userId;
        $this->key = $userId ? self::PREFIX_JWT . $userId : '';
        $this->redisClient = Redis::connection($userCountry);
    }

    public function storeJwt(string $jwt, int $ttl = JwtService::TTL_JWT) : void
    {
        $this->deleteJwt();

        $this->redisClient->set($this->key, $jwt);
        $this->redisClient->expire($this->key, $ttl);
        //inverse key
        $this->redisClient->set(self::PREFIX_JWT . $jwt, $this->userId);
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

    public function deleteJwt() : void
    {
        if ($this->redisClient->exists($this->key)) {
            $jwt = $this->redisClient->get($this->key);
            $this->redisClient->del($this->key);
            $this->redisClient->del(self::PREFIX_JWT . $jwt);
        }
    }

}