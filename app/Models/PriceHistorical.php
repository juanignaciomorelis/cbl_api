<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PriceHistorical extends MasterModel
{
    use HasFactory;

    protected $table = 'PreciosHistorial';
    protected $guarded = [];
    protected $primaryKey = 'IDHistorial';
    public $timestamps = false;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
}
