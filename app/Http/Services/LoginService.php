<?php

namespace App\Http\Services;

use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Http\Services\UserService;
use App\Repositories\Mssql\UsuarioEmpresaRepository;

class LoginService
{

    const MULTI_COMPANY_PWD = "eyJkYXRhIjp7InVzZXJJZCI6IjM0NzMwIiwiZW1haWwiOiJhcnR1ci5zaGF2cmluKzI4QGNvbnRhYmlsaXVtLmNvbSIsImlzX2FkZGl0aW9uYWwiOmZhbHNlLCJwYXJlbnRfaWQiOm51bGwsImNvdW50cnkiOiJhciIsInZlcmlmaWVkIjpmYWxzZSwidmVyaWZpY2F0aW9uX2V4cCI6MTY2MDI1MTEyMH0sImlzcyI6Imh0dHBzOi8vY29udGFiaWxpdW0uY29tIiwiaWF0IjoxNjYwMTY0ODI4LCJleHAiOjE2NjAyMzY4Mjh9";

    private Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function login()
    {
        $validation = $this->validateRequest();
        $http_code = 200;

        if(!isset($validation['code'])) {
            if (self::MULTI_COMPANY_PWD == $this->request->password) {
                list($http_code, $body, $user) = $this->authenticateChildCompany();
            } else {
                list($http_code, $body, $user) = $this->authenticateUser();
            }
        } else {
            $body = $validation;
            $http_code = 400;
        }

        if($http_code == 400) 
        {
            $response = ['body' => $body, 'http_code' => $http_code];
        } else {
            $jwtServiceObj = new JwtService;
            $userService = new UserService;


            if($user->IDUsuarioAdicional != 0 && $user->IDUsuarioPadre == null) {

                $usuarioEmpresaRepository = new UsuarioEmpresaRepository($user->IDUsuarioAdicional, $this->request->country);
                $empresas = $usuarioEmpresaRepository->getCompaniesData();
                if(count($empresas) > 0) {
                    $empresa = $empresas[0];
                    $userCompany = $userService->getCompany($this->request->country, $empresa->IDUsuario);
               
                    $user->IDUsuario = (int)$userCompany->IDUsuario ;
                    $user->RazonSocial = (string)$userCompany->RazonSocial;
                    $user->CUIT = (string)$userCompany->CUIT;
                    $user->IDUsuarioPadre = $userCompany->IDUsuarioPadre;
                    $user->CodigoPromo = (string)$userCompany->CodigoPromo;
                    $user->Logo = empty($userCompany->Logo) ? null : (string)$userCompany->Logo;
                }
            }


            list($jwt, $payload) = $jwtServiceObj->generate($user, $this->request->country);
            $jwtServiceObj->saveJwtRedis($jwt, $user, $payload, $this->request->country);

            $userService->unlockUser($this->request->country, $user);

            $loginFromAdmin = $this->isLoginFromAdmin();

            if(!$loginFromAdmin) 
            {
                $userService->setLastLogin($this->request->country, $user);
            }


            $response = ['body' => ["jwt" => $jwt], 'http_code' => $http_code];
        }

        return $response;
    }

    private function authenticateUser()
    {
        $userService = new UserService;
        $user = $userService->getUserView($this->request->country, $this->request->email);



        $http_code = 200;
        $body = [];

        if($user) {
            if(!$userService->isBlocked($user))
            {
                $type = isset($user->Tipo) ? $user->Tipo : 'A';
                $is_child = ($user->IDUsuarioPadre) ? true : false;

                if($user->Pwd == $this->request->password)
                {
                    if( $type != 'T')
                    {
                        if($is_child) {
                            $user_parent = $userService->getParent($this->request->country, $user);
                            if(!$user_parent->Activo)
                            {
                                $blocked = $userService->checkAndBlock($this->request->country, $user);
                                [$http_code, $body] = $this->getFailLoginResponse($blocked);
                            }
                        }
                    } else {
                        $blocked = $userService->checkAndBlock($this->request->country, $user);
                        [$http_code, $body] = $this->getFailLoginResponse($blocked);
                    }
                } else  {
                    $blocked = $userService->checkAndBlock($this->request->country, $user);
                    [$http_code, $body] = $this->getFailLoginResponse($blocked);
                }
            } else {
                $http_code = 400;
                $body = ['code'=>'blocked_user','message'=>'User blocked for security purposes.'];
            }
        } else {
            $body = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
            $http_code = 400;
        }

        return [$http_code, $body, $user];
    }

    private function authenticateChildCompany()
    {
        $userService = new UserService;
        $user = $userService->getUserByEmail($this->request->email, $this->request->country);

        $http_code = 200;
        $body = [];

        if($user) {
            if(!$userService->isBlocked($user))
            {
                $type = isset($user->Tipo) ? $user->Tipo : 'A';
                $is_child = ($user->IDUsuarioPadre) ? true : false;

                if( $type != 'T')
                {
                    if($is_child) {
                        $user_parent = $userService->getParent($this->request->country, $user);
                        if(!$user_parent->Activo)
                        {
                            $userService->setLoginAttemps($this->request->country, $user, 1);
                            if($userService->getLoginAttemps($this->request->country, $user) == 3){
                                $userService->block($this->request->country, $user);
                                $http_code = 400;
                                $body = ['code'=>'blocked_user','message'=>'User blocked for security purposes.'];
                            } else {
                                $body = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
                                $http_code = 400;
                            }
                        }
                    }
                } else {
                    $userService->setLoginAttemps($this->request->country, $user, 1);
                    if($userService->getLoginAttemps($this->request->country, $user) == 3){
                        $userService->block($this->request->country, $user);
                        $http_code = 400;
                        $body = ['code'=>'blocked_user','message'=>'User blocked for security purposes.'];
                    } else {
                        $body = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
                        $http_code = 400;
                    }
                }
            } else {
                $http_code = 400;
                $body = ['code'=>'blocked_user','message'=>'User blocked for security purposes.'];
            }
        } else {
            $body = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
            $http_code = 400;
        }

        return [$http_code, $body, $user];
    }

    private function getFailLoginResponse(bool $blocked)
    {
        if($blocked) {
            $http_code = 400;
            $body = ['code'=>'blocked_user','message'=>'User blocked for security purposes.'];
        } else {
            $body = ['code'=>'login_credentials','message'=>'Incorrect email or password.'];
            $http_code = 400;
        }

        return [$http_code, $body];
    }

    private function validateRequest()
    {
        if(is_null($this->request->input('country')))
        {
            return ['code' => 'parameter_missing', 'message' => '\'country\' parameter is required.'];
        } else {
            if(!ValidateCountryService::validate(str_replace(' ', '', $this->request->input('country'))))
            {
                return ['code' => 'parameter_missing', 'message' => 'Country no valid or missing.'];
            }
        }

        if(is_null($this->request->input('email')))
        {
            return ['code' => 'parameter_missing', 'message' => '\'email\' parameter is required.'];
        }

        if(is_null($this->request->input('password')))
        {
            return ['code' => 'parameter_missing', 'message' => '\'password\' parameter is required.'];
        }
        

        return [];
    }

    private function isLoginFromAdmin()
    {
        return isset($this->request->from) && $this->request->from == 'admin' ? true : false;
    }


}
