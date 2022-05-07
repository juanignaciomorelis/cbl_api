<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;


class CodeValidationRedis
{
    /**
     * @var string Prefix for token codes.
     */
    const PREFIX_VALIDATION_CODE = 'user_id_';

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
    const TTL_EMAIL_VALIDATION_CODE = '180'; // 3 mins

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

    /**
     * User id
     *
     * @var int
     */
    protected $user_id;

    protected $user_country;

    public function __construct(int $user_id, string $user_country)
    {
        $this->user_id      = $user_id;
        $this->user_country = $user_country;
    }

    /**
     * Create validation code by user id and counters
     *
     * @return string|null
     */
    public function assignEmailVerificationCode()
    {
        $code = self::generateCode();
        $this->redis->getMaster()->set(
            self::PREFIX_VALIDATION_CODE . $this->user,
            json_encode(["code" => $code])
        );
        $this->getMaster()->expire(self::PREFIX_VALIDATION_CODE . $this->user, self::TTL_EMAIL_VALIDATION_CODE);

        return $this->getAuthCode();
    }

    /**
     * Search validation code by user id
     *
     * @return string|null
     */
    public function getCode()
    {
        return Redis::connection($this->user_country)->exists(self::PREFIX_VALIDATION_CODE . $this->user_id) ?
            Redis::connection($this->user_country)->get(self::PREFIX_VALIDATION_CODE . $this->user_id) :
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
        return $this->getCodeValue($this->getCode()) == $userCode;
    }

    /**
     * Search validation code code by user id
     *
     * @param string $code
     *
     * @return string|null
     */
    public function getCodeValue($code)
    {
        $vCode = json_decode($code, true);

        if (is_null($vCode)) {
            return null;
        }

        return $vCode['code'];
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