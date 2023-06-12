<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class AccountPlan extends MasterModel
{
    use HasFactory;

    protected $table = 'PlanDeCuentas';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDPlanDeCuenta';
    
    public $incrementing = true;
    
    protected $keyType = 'int';
    
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDPlanDeCuenta" => "integer",
        "IDUsuario" => 'integer',
        "Nombre" => "string",
        "Codigo" => "string",
        "IDPadre" => "integer",
        "AdminiteAsientoManual" => "bool",
        "TipoDeCuenta" => "string",
        "Excluir" => "bool",
        "ExcluirOficial" => "bool"
    ];
}
