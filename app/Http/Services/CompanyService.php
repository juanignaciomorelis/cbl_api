<?php

namespace App\Http\Services;

use App\Models\UsuariosAdicionales;
use App\Repositories\Mssql\UsuariosRepository;
use App\Repositories\Mssql\UsuarioEmpresaRepository;

class CompanyService
{

    public function CompaniesList( int $userID, mixed $parentID, bool $isAdditional, string $dbCountry)
    {           

        if($isAdditional) {

            $userRepositoryRepository = new UsuarioEmpresaRepository($userID, $dbCountry);

            $companiesList = $userRepositoryRepository->companiesList();
            
        } else{

            $userRepository = new UsuariosRepository($userID, $dbCountry);

            $companiesList = $userRepository->companiesList( $parentID );

        }

        $response = [];

        foreach ($companiesList as $company) {
            $response[] = (object) [
                'userId'    => (int) $company->IDUsuario,
                'name'      => (string) $company->RazonSocial
            ];
        }

        return $response;
    }


    public function changeCompany( int $userID, mixed $parentID, bool $isAdditional, int $idToChange, string $dbCountry)
    {        
        $userservice        = new UserService;

        if ($isAdditional) 
        {            
            $userRepository     =   new UsuarioEmpresaRepository($userID, $dbCountry);
            $companiesList      =   $userRepository->companiesList();
        } else 
        {
            $userRepository     =   new UsuariosRepository($userID, $dbCountry);
            $companiesList      =   $userRepository->companiesList( $parentID );         
        }
        
        $list = [];
        foreach ($companiesList as $company) {
            $list[] = (int) $company->IDUsuario;
        }
        
        if ( in_array($idToChange, $list)) 
        {
            
            
        }
        $response = [];
        return $response;
    }

}