<?php

namespace App\Http\Services;

use App\Repositories\Mssql\UserGlobalChangeTypeRepository;
use App\Models\TipoDeCambioGlobalUsuario;

class UserGlobalChangeTypeService
{   
    private int $userId;
    private string $dbCountry;

    public function __construct(int $userId, string $dbCountry) {
        $this->userId = $userId;
        $this->dbCountry = $dbCountry;
    }

    public function createChangeType(float $changeTypeValue) : ?TipoDeCambioGlobalUsuario {
        $userGlobalChangeTypeRepository = new UserGlobalChangeTypeRepository($this->userId, $this->dbCountry);
        
        return $userGlobalChangeTypeRepository->create($changeTypeValue);
    }

}
