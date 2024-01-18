<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;

class CollectionPaymentMethod extends MasterModel
{
    use HasFactory;

    protected $table = 'CobranzasFormasDePago';
    public $timestamps = false;
    protected $primaryKey = 'IDForma';
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
    
    protected $casts = [
        "IDForma" => "integer",
        "IDCobranza" => 'integer',
        "Importe" => "float",
        "IDCheque" => 'integer',
        "IDBanco" => "integer",
        "IDNotaCredito" => "integer",
        "IDCaja" => "integer",
        "IDMoneda" => "integer",
        "IDComprobanteAsociado" => "integer",
        "IDPagoACuenta" => "integer"
    ];
}
