<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;


class CodeValidationRedis
{
    /**
     * @var string Prefix for token codes.
     */
    const PREFIX_VALIDATION_CODE = 'user_id_code_';

    /**
     * @var string Prefix for verification code fails counter.
     */
    const PREFIX_VALIDATION_CODE_FAILS = 'validation_code_fails_';

    /**
     * @var string Prefix verification code resend code counter.
     */
    const PREFIX_VALIDATION_CODE_RESEND = 'validation_code_resend_';

    /**
     * @var string Prefix to users locked by retries exceeded.
     */
    const PREFIX_VALIDATION_CODE_LOCK = 'validation_code_lock_';

    /**
     * @var string TTL for keys.
     */
    const TTL_VALIDATION_CODE = '43200'; // 12 hours

    /**
     * @var string TTL for email validation code keys.
     */
    const TTL_EMAIL_VALIDATION_CODE = '1440'; // 24 hs.

    /**
     * @var string TTL for validation code fail keys.
     */
    const TTL_VALIDATION_CODE_FAILS = '2592000'; // 30 days

    /**
     * @var string TTL for validation code resend keys.
     */
    const TTL_VALIDATION_CODE_RESEND = '3600'; // 1 hour

    /**
     * @var string TTL for validation code lock keys.
     */
    const TTL_VALIDATION_CODE_LOCK = '3600'; // 1 hour

    /**
     * @var string Element name to counters
     */
    const COUNT_ELEMENT = 'count';

    //claramente debe haber clase herencia, me da paja ahora. (Podriamos meter una clase enum (php 8))
    const COUNTRY_CODE = [
        'Argentina' => 'ar',
        'Uruguay'   => 'uy',
        'Chile'     => 'cl'
    ];

    /**
     * User id
     *
     * @var int
     */
    protected $user_id;

    /**
     * Redis Client
     *
     * @var Redis
     */
    protected $redisClient = null;

    public function __construct(int $userId, string $userCountry)
    {
        $this->user_id = $userId;
        $this->redisClient = Redis::connection($userCountry);
    }

    /**
     * Create validation code by user id and counters
     *
     * @return string|null
     */
    public function assignEmailVerificationCode()
    {
        $code = self::generateCode();
        $key = self::PREFIX_VALIDATION_CODE . $this->user_id;

        $this->redisClient->set($key, json_encode(["code" => $code]));
        $this->redisClient->expire($key, self::TTL_EMAIL_VALIDATION_CODE);

        return $this->getCode();
    }

    /**
     * Search validation code by user id
     *
     * @return string|null
     */
    public function getCode()
    {
        return $this->redisClient->exists(self::PREFIX_VALIDATION_CODE . $this->user_id) ?
            $this->redisClient->get(self::PREFIX_VALIDATION_CODE . $this->user_id) :
            null;
    }

    /**
     * Compares validation code email verification code with code sent by user
     *
     * @param $userCode
     *
     * @return bool
     */
    public function validateUserCode($userCode)
    {
        if(is_null($this->getCode()) || json_decode($this->getCode())->code != $userCode) {
            return false;
        }

        return self::PREFIX_VALIDATION_CODE . $this->user_id;
    }

    /**
     * delete user code
     *
     * @param $userCode
     *
     * @return void
     */
    public function deleteUserCode($key)
    {
        $this->redisClient->del($key);
    }


    /**
     * Creates an string code with only digits
     *
     * @return string
     */
    public static function generateCode()
    {
        return str_pad(
            rand(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );
    }
}