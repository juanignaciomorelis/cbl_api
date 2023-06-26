<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
//use App\Models\Scopes\UserScope;

class Seat extends MasterModel
{
    use HasFactory;

    protected $table = 'Asientos';

    public $timestamps = false;

    protected $primaryKey = 'IDAsiento';

    public $incrementing = true;
    
    protected $keyType = 'int';

    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        //static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDAsiento" => "integer",
        "IDUsuario" => 'integer',
        "Fecha" => "datetime",
        "Leyenda" => "string",
        "IDCompra" => "integer",
        "IDPago" => 'integer',
        "IDComprobante" => "integer",
        "IDCobranza" => 'integer',
        "IDGastosBancarios" => "integer",
        "IDCheque" => "integer",
        "EsAsientoCierre" => "bool",
        "EsAsientoInicio" => 'bool',
        "IDCaja" => "integer",
        "IDMovimientoDeFondo" => 'integer',
        "EsManual" => "bool",
        "IDBancoDetalle" => 'integer',
        "Numero" => "integer",
        "TipoDeCambio" => 'float',
        "Observaciones" => 'string',
        "UsuarioAlta" => "string",
        "UsuarioModifica" => 'string',
        "EsAjusteInflacion" => "bool",
        "FechaAlta" => 'datetime',
        "FechaModificacion" => 'datetime'
    ];
    
    /*public function details() {
        return $this->hasMany(SeatDetail::class, 'IDAsiento', 'IDAsiento');
    }*/
}
