<?php

namespace App\Rules\Receipt;

use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use Illuminate\Contracts\Validation\Rule;

class NotAnotherSellerRule implements Rule
{
    private UsuarioAdicionalRepository $repository;

    public function __construct()
    {
        $this->repository = new UsuarioAdicionalRepository;
    }


    /**
     * Validate the given attribute and value.
     *
     * @param string $attribute The name of the attribute being validated.
     * @param mixed $value The value of the attribute being validated.
     * @return bool Returns true if the validation passes, false otherwise.
     */
    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true;
        }

        $additionalUserId = intval(JWTAuth::aditionalId());
        $additional = $this->repository->getAdditionalUser(JWTAuth::aditionalId());

        if (!empty($additional) && $additional->Tipo !== 'A') {
            return !empty($additionalUserId) && $additionalUserId === $value;
        }

        return true;
    }

    public function message()
    {
    }
}
