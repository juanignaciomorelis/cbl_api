<?php

namespace App\Rules\Receipt;

use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\UsuarioAdicionalRepository;
use Illuminate\Contracts\Validation\Rule;

class NotAnotherSellerRule implements Rule
{
    private UsuarioAdicionalRepository $repository;

    public function __construct(private readonly int $userId)
    {
        $this->repository = new UsuarioAdicionalRepository;
    }


    public function passes($attribute, $value)
    {
        if ($this->userId === $value) {
            return false;
        }

        $loggedUser = JWTAuth::id();
        if ($loggedUser === $value) {
            return true;
        }

        $user = $this->repository->getAdditionalUser(JWTAuth::aditionalId());
        return $user->Tipo === 'A';
    }

    public function message()
    {

    }
}
