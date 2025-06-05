<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\UsuarioView;
use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Http\Services\UserService;
use App\Http\Resources\AuthResource;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\ValidationCodeService;
use App\Http\Requests\ChildUserCreateRequest;
use App\Http\Requests\ChildUserInactivateRequest;
use App\Http\Services\LimitationService;
use App\Http\Services\UsuarioAdicionalService;
use App\Repositories\Mongo\LimitationsMongoRepository;
use App\Repositories\Mssql\UsuarioAddinRepository;
use App\Enums\AddinsEnum;

class UserController extends Controller
{

    public function changePassword()
    {
        
    }

    public function modifyEmail(Request $request)
    {   
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));
        $userService = new UserService();

        if(!filter_var($request->email, FILTER_VALIDATE_EMAIL))
        {
            return response()->json(['code'=>'email_format','message'=>'Invalid email format.'], 400);
        }

        
        if(is_null($jwt_decode) || !isset($jwt_decode->userId) || !isset($jwt_decode->country))
        {
            return response()->json(['code'=>'jwt_invalid','message'=>'Invalid jwt.'], 401);
        }
        
        try {
            $exists = $userService->mailExists($request->email, $jwt_decode->country);
            
            if($exists) {
                return response()->json(['code' => 'email_exists', 'message' => 'Email duplicated.'], 400);
            } 

            $userId = $jwt_decode->additional_id ? $jwt_decode->additional_id : $jwt_decode->userId;

            $user = $userService->getUserById($jwt_decode->country, $userId, $jwt_decode->is_additional);
            $is_validated = $userService->mailValidated($jwt_decode->country, $userId, $jwt_decode->is_additional);

            if(!$is_validated) {
                $user->update([  'Email' => $request->email ]);
            } else {
                return response()->json(null, 400);
            }
            

        } catch (\Exception $e) {
            return response()->json(null, 400);
        }

        $validationCodeServiceObj = $this->mockValidationCodeService($jwt_decode->userId, $jwt_decode->country);
        $code = $validationCodeServiceObj->generateEmailVerificationCode();
    
        if (is_null($code))
        {
            $message = ['code'=>'code_no_generated','message'=>'You must to send a new verification code.'];
            return response()->json($message, 400);
        }
    
        $validationCodeServiceObj->sendConfirmationEmail($request->input('email'), (json_decode($code))->code);


        return response()->json([], 200);
    }

    public function getPermissions(Request $request) {
        $user_service = new UserService();
        $jwt_service = $this->mockJwtService();
        $jwt_decode  = $jwt_service->decode($request->header('Authorization'));

        $userId = $jwt_decode->additional_id ? $jwt_decode->additional_id : $jwt_decode->userId;

        $notifications = $user_service->getPermissions($userId, $jwt_decode->is_additional, $jwt_decode->country);

        return response()->json($notifications, 200);
    }

    /**
     * Allows validate if jwt is valid.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function validateJwt(Request $request)
    {
        $jwt = $request->header('Authorization');

        $decoded = $this->mockJwtService()->decode($jwt);

        return response()->json(['userId' => $decoded->userId], 200);
    }


    private function emailExists(string $email, string $country)
    {
        $user = Usuario::on($country)->where('Email', $email)->first();

        return $user ? true : false;
    }


    private function mockJwtService()
    {
        return new JwtService();
    }

     private function mockValidationCodeService(int $userId, string $country)
    {
        return new ValidationCodeService($userId, $country);
    }
    

    public function showAuthenticated(Request $request){
        if(JWTAuth::guest()) return;
        return new AuthResource(Usuario::on(JWTAuth::country())->where('IDUsuario', JWTAuth::id())->with(['plan', 'plan.plan', 'rounding'])->first());
        
    }
    
    public function showAdditionals(Request $request){
        $userService = new UserService();
        return $userService->getAdditionalUsers(JWTAuth::id(), JWTAuth::isAditional(), JWTAuth::aditionalId(), JWTAuth::country(),$request->Query());
    }
    
    public function showObservations() {
        $userService = new UserService();
        return $userService->getObservations(JWTAuth::country(), JWTAuth::id());
    }
    
    public function createChildUser(ChildUserCreateRequest $request)
    {
        $payload = $request->merge([
            'country'  => JWTAuth::country(),
            'userId'   => JWTAuth::id(),
            'parentId' => JWTAuth::parentId(),
            'planId'   => JWTAuth::plan()
        ]);

        $payload->cuit = (string)$payload->cuit;
        
        $userService = new UserService();
        $createChildUser = $userService->createChildUser($payload);

        return response()->json(['userId' => $createChildUser])->setStatusCode(201);
    }
    
    public function inactivateChildUser(ChildUserInactivateRequest $request, int $userId)
    {
        $payload = $request->merge([
            'userId'   => JWTAuth::id(),
            'country'  => JWTAuth::country(),
            'userName' => JWTAuth::name(),
            'putUserId' => $userId
        ]);

        $userService = new UserService();
        $userService->inactivateChildUser($payload);

        $limitations = new LimitationService($userId, JWTAuth::country(), JWTAuth::plan());
        $limitations->inactivateChildUser(JWTAuth::id());

        $additionalUserService = new UsuarioAdicionalService(JWTAuth::country());
        $additionalUserService->inactivateAdditionalUsers($userId);

        return response()->json(['userId' => $userId])->setStatusCode(200);
    }
    
    public function viewAddins()
    {
        /*
         * planes viejos usar cuit y addins?
         * PLANES VIEJOS
         * TABLA: USUARIOS->cantEmpresas
         * exceedsCompanyLimit();
         * -- Se observa que desde el admin al darle un addin extra se suma +1 en la columna cantEmpresas de la tabla Usuarios
         * 
         * Planes nuevos usar solo cuits
         * PLANES NUEVOS
         * $limitation->getLimitationUsages('cuits');
         * -- Se especula que desde el admin por cada addin extra se suma +1 en limitations->cuit->max
         * 
         * TRAIT
        */

        $limitation = new LimitationsMongoRepository(JWTAuth::id(), JWTAuth::country());
        $addin = new UsuarioAddinRepository(JWTAuth::id(), JWTAuth::country());

        $hasAddin = true;

        if (!$limitation->getLimitationUsages('cuits') &&
            !$addin->hasCountAddin(JWTAuth::user(), AddinsEnum::OneExtraCUIT, JWTAuth::planEndDate())){
            $hasAddin = false;
        } else {
            $userService = new UserService();
            $createChildUser = $userService->exceedsCompanyLimit(JWTAuth::country(), JWTAuth::id(), JWTAuth::parentId(), JWTAuth::plan());
            
            if ($createChildUser) $hasAddin = false;
        }
        
        return response()->json(['hasAddin' => $hasAddin])->setStatusCode(200);
    }
}