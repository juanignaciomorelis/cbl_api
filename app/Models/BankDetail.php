<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class BankDetail extends MasterModel
{
    use HasFactory;

    protected $table = 'BancosDetalle';
    public $timestamps = false;
    protected $primaryKey = 'IDBancoDetalle';
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDBancoDetalle" => "integer",
        "IDUsuario" => 'integer',
        "Importe" => "float",
        "Fecha" => "datetime",
        "FechaAlta" => "datetime",
        "IDPlanDeCuenta" => "integer",
        "IDBanco" => "integer",
        "IDCategoria" => "integer",
        "IDMoneda" => "integer",
        "TipoDeCambio" => "float"
    ];
}
