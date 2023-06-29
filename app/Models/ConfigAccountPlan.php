<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class ConfigAccountPlan extends MasterModel
{
    use HasFactory;

    protected $table = 'ConfiguracionPlanDeCuenta';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDConfiguracionPlanDeCuenta';
    
    public $incrementing = true;
    
    protected $keyType = 'int';
    
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
}
