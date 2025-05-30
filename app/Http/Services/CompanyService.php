<?php

namespace App\Http\Services;

use App\Http\Services\UserService;
use App\Http\Services\JwtService;

use App\Repositories\Mssql\UsuariosRepository;
use App\Repositories\Mssql\UsuarioEmpresaRepository;

class CompanyService
{

    public function CompaniesList( int $userID, mixed $parentID, int $additionalId, string $dbCountry, bool $status, bool $loggedCompanyView)
    {
        if($additionalId > 0)
        {
            $userRepositoryRepository = new UsuarioEmpresaRepository($additionalId, $dbCountry);
            $companiesList = $userRepositoryRepository->companiesList($userID, $status, $loggedCompanyView);
        } else{
            $userRepository = new UsuariosRepository($userID, $dbCountry);
            $companiesList = $userRepository->companiesList($parentID, $status, $loggedCompanyView);
        }

        $response = [];

        foreach ($companiesList as $company) {
            if ($additionalId) {
                $response[] = [
                    'userId' => (int)$company->IDUsuario,
                    'parentId' => (int)$company->usuario->IDUsuarioPadre,
                    'logo' => (string)$company->usuario->Logo,
                    'status' => (bool)$company->usuario->Activo,
                    'name' => (string)$company->usuario->RazonSocial,
                    'address' => (string)$company->usuario->Domicilio,
                    'city' => (string)$company->usuario->city->Nombre,
                    'state' => (string)$company->usuario->province->Nombre,
                    'cuit' => (int)$company->usuario->CUIT,
                    'taxCondition' => (string)$company->usuario->CondicionIva
                ];
            } else {
                $response[] = [
                    'userId' => (int)$company->IDUsuario,
                    'parentId' => (int)$company->IDUsuarioPadre,
                    'logo' => (string)$company->Logo,
                    'status' => (bool)$company->Activo,
                    'name' => (string)$company->RazonSocial,
                    'address' => (string)$company->Domicilio,
                    'city' => (string)$company->city->Nombre,
                    'state' => (string)$company->province->Nombre,
                    'cuit' => (int)$company->CUIT,
                    'taxCondition' => (string)$company->CondicionIva
                ];
            }
        }

        return $response;
    }


    public function changeCompany(int $switchUserID, mixed $jwtData)
    {  
        $userID = $jwtData->userId;
        $parentID = $jwtData->parent_id;
        $additionalId = !is_null($jwtData->additional_id) ? $jwtData->additional_id : 0;
        $dbCountry = $jwtData->country;

        $response = ['body' => null, 'http_code' => 401];

        if ($additionalId > 0) 
        {
            $userCompanyRepository  =   new UsuarioEmpresaRepository($additionalId, $dbCountry);
            $companiesList      =   $parentID == $switchUserID
                                ?   $userCompanyRepository->getParentData($parentID)
                                :   $userCompanyRepository->getCompaniesData();

        } else 
        {
            $userRepository     =   new UsuariosRepository($userID, $dbCountry);
            $companiesList      =   $parentID == $switchUserID
                                ?   $userRepository->getParentData($parentID)
                                :   $userRepository->getCompaniesData($parentID);
        }

        foreach ($companiesList as $company) {
            if ($switchUserID == $company->IDUsuario) 
            {
                $userToChange = [
                    'email' => (string)$company->Email,
                    'IDPadre' => isset($company->IDUsuarioPadre) ? $company->IDUsuarioPadre : null,
                    'userType' => $company->Tipo ? $company->Tipo : 'A'
                ];
            }
        }
        
        #temporary remove validation ($switchUserID != $userID) to fix issue with .net
        if (isset($userToChange) && $userToChange['userType'] != "T") 
        {
            $jwtServiceObj  = new JwtService;
            $userService    = new UserService;
            
            $user   = $userToChange['IDPadre']
                    ? $userService->getUserByEmail($userToChange['email'],  $dbCountry)
                    : $userService->getUserView($dbCountry, $userToChange['email']);

            $user->originalLoginEmail = $jwtData->email;

            if ($additionalId > 0) {
                $user->additionalId = $additionalId;
                $user->additionalType = $jwtData->user_type;
            }

            list($jwt, $payload) = $jwtServiceObj->generate($user, $dbCountry);
            $jwtServiceObj->saveJwtRedis($jwt, $user, $payload, $dbCountry);

            $response = ['body' => ["jwt" => $jwt], 'http_code' => 200];
        }

        return $response;
    }

}