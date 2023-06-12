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

    public $incrementing = true;
    
    protected $keyType = 'int';

    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDBancoDetalle" => "integer",
        "IDUsuario" => 'integer',
        "TipoMovimiento" => "string",
        "Concepto" => "string",
        "Importe" => "float",
        "Observaciones" => 'string',
        "Fecha" => "datetime",
        "FechaAlta" => "datetime",
        "MedioDePago" => "string",
        "Ticket" => "string",
        "IDPlanDeCuenta" => "integer",
        "IDBanco" => "integer",
        "IDCategoria" => "integer",
        "IDMoneda" => "integer",
        "TipoDeCambio" => "float"
    ];
}
