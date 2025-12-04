<?php

namespace App\Providers\Addons;

use App\Http\Services\JwtService;
use App\Models\Usuario;
use App\Models\UsuariosAdicionales;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class JWTAuth
{

    public function __construct(
        private Request $request,
        private $token = null,
        private $user = null,
        private $aditional = false,
        private $decode = null,
        private $aditionalUser = null
    ) {
        if ($request->hasHeader('Authorization')) {
            $this->token =  trim(str_replace("Bearer", "", $request->header('Authorization')));
            $this->decode = $this->decode();
            if ($this->decode) {
                $this->aditional = $this->isAditional();
                $this->user = $this->user();
                $this->aditionalUser = $this->aditionalUser();
            }
        } else {
            //Autorizacion desatendida para los Jobs
            if ($request->path() != 'api/login') {
                $redis = json_decode(Redis::connection(config('queue.connections.redis.connection'))->lpop('cbl_bulkimport_queue'));
                if ($redis) {
                    $this->token =  trim(str_replace("Bearer", "", $redis->token));
                    $this->decode = $this->decode();
                    if ($this->decode) {
                        $this->aditional = $this->isAditional();
                        $this->user = $this->user();
                        $this->aditionalUser = $this->aditionalUser();
                    }
                }
            }
        }
    }

    public function aditionalUser(){
        return ($this->aditionalUser ?? UsuariosAdicionales::on($this->country())->find($this->aditionalId()));
    }

    public function guest()
    {
        if (!$this->user)
            return true;
        return false;
    }

    public function check()
    {
        if ($this->user)
            return true;
        return false;
    }

    public function user(){
        return ($this->user ?? Usuario::on($this->country())->find($this->id()));
    }

    public function isAditional()
    {
        if ($this->decode)
            return $this->decode->is_additional;
        return null;
    }

    public function aditionalId()
    {
        if ($this->decode)
            return $this->decode->additional_id;
        return null;
    }

    public function isMultiCurrency()
    {
        if ($this->decode)
            return $this->decode->multi_currency;
        return null;
    }

    public function parentId(){
        if($this->decode)
            return $this->decode->parent_id;
        return null;
    }

    public function emailJwt(){
        if($this->decode)
            return $this->decode->email;
        return null;
    }

    public function country(){
        if($this->decode)
            return $this->decode->country;
        return null;
    }

    public function id(){
        if($this->decode)
            return $this->decode->userId;
        return null;
    }

    public function accountPlan(){
        return $this->decode->account_plan;
    }

    /**
     * @throws \DateMalformedStringException
     */
    public function planEndDate(): DateTime
    {
        return new DateTime($this->decode->plan_expire_at);
    }

    public function decode(){
        $jwt = new JwtService();
        return $jwt->decode($this->token);
    }

    public function hasPermission($permission)
    {
        $payload = is_array($permission) ? $permission : [$permission];
        $permission = $this->validationNumeric($permission) ? $permission : $this->map($payload, 'FORMS');

        if ($this->aditional && $this->aditionalUser?->Tipo === "C") {
            $permissionFiltered = [];
            $permissions = $this->aditionalUser->permissions()->get();

            if (is_array($permission))
                $permissionFiltered = $permissions->filter(fn ($item) => in_array($item->IDFormulario, $permission));
            else
                $permissionFiltered = $permissions->filter(fn ($item) => in_array($item->IDFormulario, [$permission]));

            if ($permissionFiltered->count() > 0) return true;
            return false;
        }

        if ($this->aditional && $this->aditionalUser?->Tipo === "B") return false;

        return true;
    }

    public function hasRole($role)
    {
        $payload = is_array($role) ? $role : [$role];
        $role = $this->validationNumeric($role) ? $role : $this->map($payload, 'ROLES');

        if ($this->aditional && $this->aditionalUser?->Tipo === "B") {
            $roleFiltered = [];
            $roles = $this->aditionalUser->roles()->get();

            if (is_array($role))
                $roleFiltered = $roles->filter(fn ($item) => in_array($item->IDRol, $role));
            else
                $roleFiltered = $roles->filter(fn ($item) => in_array($item->IDRol, [$role]));

            if ($roleFiltered->count() > 0) return true;

            return false;
        }

        if ($this->aditional && $this->aditionalUser?->Tipo === "C") return false;

        return true;
    }

    public function hasAction($action)
    {
        $payload = is_array($action) ? $action : [$action];
        $action = $this->validationNumeric($action) ? $action : $this->map($payload, 'ACTIONS');

        if ($this->aditional && $this->aditionalUser?->Tipo === config("permissions.ACCESS.PERSONALIZED", false)) {
            $actionFiltered = [];
            $actions = $this->aditionalUser->actions()->get();

            if (is_array($action))
                $actionFiltered = $actions->filter(fn ($item) => in_array($item->IDPermiso, $action));
            else
                $actionFiltered = $actions->filter(fn ($item) => in_array($item->IDPermiso, [$action]));

            if ($actionFiltered->count() > 0) return true;

            return false;
        }

        if ($this->aditional && $this->aditionalUser?->Tipo === config("permissions.ACCESS.RESTRICTED", false)) return false;

        return true;
    }

    private function map($actions, $group)
    {
        $permissions = config("permissions.{$group}", []);
        $response = [];

        foreach ($actions as $action) {
            if ($permissions[$action] ?? null) $response[] = $permissions[$action];
        }

        return $response;
    }

    private function validationNumeric($payload)
    {
        if (is_array($payload))
            foreach ($payload as $value) {
                if (!is_numeric($value)) return false;
            }
        else
            if (!is_numeric($payload)) return false;

        return true;
    }

    public function hasPlan($plan) : bool
    {
        $response   = false;
        if ($this->decode) {
            $payload    = is_array($plan) ? $plan : [$plan];
            $isNumeric  = $this->validationNumeric($plan);

            if($isNumeric)  $response   = in_array($this->decode->plan_id, $payload);
            if(!$isNumeric) $response   = in_array($this->decode->plan_name, $payload);
        }

        return $response;
    }

    public function plan(){
        if($this->decode)
            return $this->decode->plan_id;
        return null;
    }

    public function hasLimitations() : bool {
        if ($this->decode->country != 'ar') return false;
        return isset(config('limitations.plans')[$this->decode->plan_id]);
    }

    public function type() {
        if ($this->decode)
            return $this->decode->user_type;
        return null;
    }

    public function name() {
        if ($this->decode)
            return $this->decode->business_name;
        return null;
    }
}
