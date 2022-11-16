<?php

namespace App\Http\Services;

use App\Http\Services\UserService;
use App\Http\Services\JwtService;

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


    public function changeCompany( int $userID, mixed $parentID, bool $isAdditional, int $switchUserID, string $dbCountry)
    {        
        $response = [
            'body'      => null,
            'http_code' => 401
        ];

        $userRepository             =   new UsuariosRepository($userID, $dbCountry);
        $userCompanyRepository      =   new UsuarioEmpresaRepository($userID, $dbCountry);

        $companiesList              =   $userRepository->getCompaniesData($switchUserID, $parentID)
                                    ?   $userRepository->getCompaniesData($switchUserID, $parentID)
                                    :   $userCompanyRepository->getCompaniesData($userID);

        foreach ($companiesList as $company) {
            if ($switchUserID === $company->IDUsuario) {
                $userToChange = [
                    'email' => (string)$company->Email,
                    'IDPadre' => $company->IDUsuarioPadre ? $company->IDUsuarioPadre : null,
                    'userType' => $company->Tipo ? $company->Tipo : 'A'
                ];
            }
        }
        
        if ( $switchUserID != $userID && isset($userToChange) && $userToChange['userType'] != "T") 
        {
            $jwtServiceObj  = new JwtService;
            $userService    = new UserService;
            
            $user   = $userToChange['IDPadre']
                    ? $userService->getUserByEmail($userToChange['email'],  $dbCountry)
                    : $userService->getUserView($dbCountry, $userToChange['email']) 
            ;

            list($jwt, $payload) = $jwtServiceObj->generate($user, $dbCountry);
            $jwtServiceObj->saveJwtRedis($jwt, $user, $payload, $dbCountry);

            $response = [
                'body'      => ["jwt" => $jwt], 
                'http_code' => 200
            ];
        }

        return $response;
    }

}