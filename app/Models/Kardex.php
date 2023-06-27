<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Kardex extends MasterModel
{
    use HasFactory;

    protected $table = 'Kardex';
    protected $guarded = [];
    protected $primaryKey = 'IDKardex';
    public $timestamps = false;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
}
