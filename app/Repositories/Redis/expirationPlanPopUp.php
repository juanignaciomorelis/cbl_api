<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class expirationPlanPopUp
{
    const EXPIRED       = "POPUP_PLAN_EXPIRED_";
    const EXPIRE_TIME   = 60 ;//86400; // 24 hours

    /**
     * Redis Client
     *
     * @var Redis
     */
    protected           $redisClient = null;
    private     string  $userCountry;
    private     int     $userID;

    public function __construct(string $userCountry, int $userID)
    {
        $this->userID       =   $userID;
        $this->userCountry  =   $userCountry;
        $this->redisClient  =   Redis::connection($this->userCountry);
    }


    public function createTtlExpire() : void
    {
        $this->redisClient->set(SELF::EXPIRED.'{'.$this->userID.'}', 1);
        $this->redisClient->expire(SELF::EXPIRED.'{'.$this->userID.'}', SELF::EXPIRE_TIME);
    }


    public function getTtlByUserId()
    {
        return $this->redisClient->get(SELF::EXPIRED.'{'.$this->userID.'}');
    }

}