<?php

namespace App\Policies;

use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserAccessPolicy
{
    use HandlesAuthorization;

    /**
     * Create a new policy instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * @param Usuario $user
     * @param $roles
     * @param array $permissions
     * @return true
     */
    public function check(Usuario $user, $roles, array $permissions = []): bool
    {
        if (JWTAuth::hasRole($roles) || JWTAuth::hasPermission($permissions)) {
            return true;
        }

        return false;
    }
}
