<?php

namespace App\Http\Services;
use App\Repositories\Mssql\UsuariosRepository;

class CompanyService
{
    public function CompaniesList( int $userID, mixed $parentID, bool $isAdditional , string $dbCountry)
    {
        $userRepository    = new UsuariosRepository($userID, $dbCountry);
        $companiesList      = $userRepository->companieList( $parentID );

        $response = [];

        foreach ($companiesList as $companie) {
            $response[] = (object) [
                'userId'    => (int) $companie->IDUsuario,
                'name'      => (string) $companie->RazonSocial
            ];
        }

        return $response;        
    }
}