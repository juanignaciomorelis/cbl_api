<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlanConfig extends MasterModel
{
    use HasFactory;

    protected $table = 'ConfiguracionPlanDeCuenta';
    protected $primaryKey = 'IDConfiguracionPlanDeCuenta';
    public $timestamps = false;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }
    
}
