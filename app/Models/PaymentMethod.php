<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;

class PaymentMethod extends MasterModel
{
    use HasFactory;

    protected $table = 'PagosFormasDePago';
    public $timestamps = false;
    protected $primaryKey = 'IDFormaPago';
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
    
    protected $casts = [
        "IDFormaPago" => "integer",
        "IDPago" => 'integer',
        "Importe" => "float",
        "IDCheque" => 'integer',
        "IDBanco" => "integer",
        "IDCaja" => "integer",
        "IDNotaCredito" => "integer",
        "IDMoneda" => "integer",
        "IDComprobanteAsociado" => "integer",
        "IDPagoACuenta" => "integer"
    ];
}
