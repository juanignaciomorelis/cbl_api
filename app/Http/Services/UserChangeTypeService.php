<?php

namespace App\Http\Services;

use App\Repositories\Mssql\UserChangeTypeRepository;
use App\Models\TipoDeCambioUsuario;

class UserChangeTypeService
{   
    private int $userId;
    private string $dbCountry;

    public function __construct(int $userId, string $dbCountry) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function saveUserChangeType(int $currencyId, float $changeTypeValue) : ?TipoDeCambioUsuario {
        
        $userChangeTypeRepository = new UserChangeTypeRepository($this->userId, $this->dbCountry);
        $currentChangeType = $userChangeTypeRepository->getLastChangeType($currencyId);

        $userChangeType = null;

        if(is_null($currentChangeType) | $currentChangeType->Valor != $changeTypeValue) {
            $userChangeType = $userChangeTypeRepository->create($currencyId, $changeTypeValue);
        } 

        return $userChangeType;
    }

}
