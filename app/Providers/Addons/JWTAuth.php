<?php
namespace App\Providers\Addons;

use App\Models\Usuario;
use Illuminate\Http\Request;
use App\Http\Services\JwtService;

class JWTAuth{
    
    public function __construct(private Request $request,  private $token = null, private $user = null){
        if($request->hasHeader('Authorization')) {
            $this->token =  trim(str_replace("Bearer", "", $request->header('Authorization')));
            $this->user = $this->user();
        }
    }

    public function guest(){
        if(!$this->user)
            return true;
        return false;
    }

    public function check(){
        if($this->user)
            return true;
        return false;
    }

    public function user(){
        return Usuario::find($this->id());
    }

    public function isAditional(){
        return $this->decode()->is_additional;
    }

    public function aditionalId(){
        return $this->decode()->additional_id;
    }

    public function country(){
        return $this->decode()->country;
    }

    public function id(){
        if($this->isAditional())
            return $this->aditionalId();
        return $this->decode()->userId;
    }

    private function decode(){
        $jwt = new JwtService();
        return $jwt->decode($this->token);
    }

}

/* 


if (empty($decoded) || !$jwtServiceObj->existJwtRedis($jwt, $decoded)) {
    return response(null,401);
}

return $next($request);
}

 */