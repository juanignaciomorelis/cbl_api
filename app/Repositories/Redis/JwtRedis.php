<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Http\Services\JwtService;

class JwtRedis
{
    const COUNTRY_CODE = [
        'Argentina' => 'ar',
        'Uruguay'   => 'uy',
        'Chile'     => 'cl'
    ];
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

    public function __construct(int $userId, string $userCountry)
    {
        $this->userId = $userId;
        $this->key = self::PREFIX_JWT . $userId;
        $this->redisClient = Redis::connection(self::COUNTRY_CODE[$userCountry]);
    }

    public function storeJwt(string $jwt) : void
    {
        $this->deleteJwt();

        $this->redisClient->set($this->key, $jwt);
        $this->redisClient->expire($this->key, JwtService::TTL_JWT);
        //inverse key
        $this->redisClient->set(self::PREFIX_JWT . $jwt, $this->userId);
        $this->redisClient->expire(self::PREFIX_JWT . $jwt, JwtService::TTL_JWT);
    }

    public function existJwt(string $jwt) : bool
    {
        return $this->redisClient->exists(self::PREFIX_JWT . $jwt);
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