<?php

namespace App\Http\Services;

class ValidationCodeService
{
    /**
     * @var int Max resend count per hour allowed
     */
    const RESEND_LIMIT_PER_HOUR = 20;

    /**
     * @var int Max fails count allowed
     */
    const FAILS_LIMIT = 3;


    protected $user = null;

    public function __construct(Usuario $user)
    {
        $this->user = $user;
    }

    /**
     * Creates a new verification code
     */
    public function generateEmailVerificationCode()
    {
        $vCode = $this->getCodeValidationRedisObject($this->user->getId());
        $vCode->assignEmailVerificationCode();
    }

    /**
     * Validates verification code code
     *
     * @param $code
     *
     * @throws WrongCodeException
     * @throws MaxFailsException
     */
    public function validateCode($code)
    {
        $vCode = $this->getCodeValidationRedisObject($this->user->getId());

        if (!$vCode->validateUserCode($code)) {
            //$vCode->incrementFailsCounter();
            //if ($vCode->getFailsCounter() > self::FAILS_LIMIT) {
                //$vCode->resetUser();
                //falta excepcion por 
            //}
        }

        //$vCode->setEmailValidated();
        //$vCode->setCompleted();
    }

    /**
     * Mocks CodeValidationRedis Object
     *
     * @param int $userId
     *
     * @return CodeValidationRedis
     */
    private function getCodeValidationRedisObject($userId)
    {
        return new CodeValidationRedis($userId);
    }

}