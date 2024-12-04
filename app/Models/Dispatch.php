<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class Dispatch extends MasterModel
{
    protected $table = 'Despachos';
    public $timestamps = false;
    protected $primaryKey = 'IDDespacho';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
}