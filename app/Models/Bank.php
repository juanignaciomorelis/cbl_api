<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class Bank extends MasterModel
{
    use HasFactory;

    protected $table = 'Bancos';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDBanco';
    
    public $incrementing = true;
    
    protected $keyType = 'int';
    
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDBanco" => "integer",
        "IDUsuario" => 'integer',
        "NroCuenta" => "string",
        "Activo" => "boolean",
        "FechaAlta" => "datetime",
        "SaldoInicial" => "float",
        "IDBancoBase" => "integer",
        "Ejecutivo" => "string",
        "Direccion" => "string",
        "Telefono" => "string",
        "Email" => "string",
        "Observaciones" => "string",
        "Tipo" => "string",
        "TipoTarjeta" => "string",
        "IDMoneda" => "integer",
        "SaldoActual" => "float",
        "EstadoModificadoPor" => "string",
        "FechaBaja" => "datetime",
    ];
    
}