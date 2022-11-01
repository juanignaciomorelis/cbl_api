<?php

namespace App\Http\Services;
use App\Repositories\Mssql\UsuariosRepository;
use App\Repositories\Mssql\UsuarioAdicionalRepository;

class CompanyService
{
    public function CompaniesList( int $userID, mixed $parentID, bool $isAdditional, string $dbCountry)
    {   
        if($isAdditional) {
            $userAdittionalRepository = new UsuarioAdicionalRepository($userID, $dbCountry);
            $parentID = $userAdittionalRepository->getParentUserID()->IDUsuario;
        }

        $userRepository = new UsuariosRepository($parentID, $dbCountry);

        $companiesList = $userRepository->companiesList( $parentID );

        $response = [];

        foreach ($companiesList as $company) {
            $response[] = (object) [
                'userId'    => (int) $company->IDUsuario,
                'name'      => (string) $company->RazonSocial
            ];
        }

        return $response;
    }

}