<?php
namespace App\Providers\Addons;

use App\Models\Usuario;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Http\Services\JwtService;
use App\Models\UsuariosAdicionales;

class JWTAuth{
    
    public function __construct(
        private Request $request,
        private $token = null,
        private $user = null,
        private $aditional = false,
        private $decode = null,
    ){
        if($request->hasHeader('Authorization')) {
            $this->token =  trim(str_replace("Bearer", "", $request->header('Authorization')));
            $this->decode = $this->decode();
            if($this->decode){
                $this->aditional = $this->isAditional();
                $this->user = $this->user();
            }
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
        if($this->aditional)
            return UsuariosAdicionales::find($this->id());
        return Usuario::find($this->id());
    }

    public function isAditional(){
        return $this->decode->is_additional;
    }

    public function aditionalId(){
        return $this->decode->additional_id;
    }

    public function country(){
        return $this->decode->country;
    }

    public function id(){
        if($this->aditional)
            return $this->aditionalId();
        return $this->decode->userId;
    }

    private function decode(){
        $jwt = new JwtService();
        return $jwt->decode($this->token);
    }

    public function hasPermission($permission){
        if($this->aditional && $this->user->Tipo === "C"){
            $permissionFiltered = [];
            $permissions = $this->user->permissions()->get();
            
            if(is_array($permission))
                $permissionFiltered = $permissions->filter(fn($item) => in_array($item->IDFormulario, $permission));
            else
                $permissionFiltered = $permissions->filter(fn($item) => in_array($item->IDFormulario, [$permission]));

            if($permissionFiltered->count() > 0) return true;
            return false;
        }

        if($this->aditional && $this->user->Tipo === "B") return false;
        
        return true;
     }
    
    public function hasRole($role){

        $role = $this->validationNumeric($role) ? $role : $this->map(is_array($role) ? $role : [$role], 'ROLES');
        dd($this->user);
        if($this->aditional && $this->user->Tipo === "B"){
            $roleFiltered = [];
            $roles = $this->user->roles()->get();

            if(is_array($role))
                $roleFiltered = $roles->filter(fn($item) => in_array($item->IDRole, $role));
            else
                $roleFiltered = $roles->filter(fn($item) => in_array($item->IDRole,[$role]));

            if($roleFiltered->count() > 0) return true;
        
            return false;
        }
        
        if($this->aditional && $this->user->Tipo === "C") return false;
        
        return true;
    }


    private function map($actions, $group)
    {
        $permissions = config("permissions.{$group}", []);

        $response = [];

        foreach ($actions as $action) {
            if($permissions[$action] ?? null) $respons[]= $permissions[$action];
        }
        
        return $response;
    }


    private function validationNumeric($payload)
    {
        if(is_array($payload))
            foreach ($payload as $value) {
                if (!is_numeric($value)) return false;
            }
        
        if(!is_numeric($payload)) return false;
        
        return true;
    }

}
