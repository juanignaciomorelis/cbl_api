<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Database\Eloquent\Builder;

class CountryScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function apply(Builder $builder, Model $model)
    {
        if(JWTAuth::guest()) $model->setConnection(request()->country);
        if(JWTAuth::check()) $model->setConnection(JWTAuth::country());
    }
}
