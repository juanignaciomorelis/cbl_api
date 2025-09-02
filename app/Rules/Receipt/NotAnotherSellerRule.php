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


    public function passes($attribute, $value)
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
