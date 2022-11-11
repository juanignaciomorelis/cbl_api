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


    public function changeCompany( int $userID, mixed $parentID, bool $isAdditional, string $userType, int $idToChange, string $dbCountry)
    {        
        $response = [
            'body'      => null,
            'http_code' => 401
        ];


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
        
        if ( $idToChange != $userID && in_array($idToChange, $list) && $userType != "T") 
        {
            $jwtServiceObj  = new JwtService;
            $userService    = new UserService;
            $email          = $userRepository->getEmail($idToChange)->Email;
            
            $user   = $parentID 
                    ? $userService->getUserView($dbCountry, $email)
                    : $userService->getUserByEmail($email,  $dbCountry)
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