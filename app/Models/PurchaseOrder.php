<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PurchaseOrder extends MasterModel
{
    use HasFactory;

    protected $table = 'OrdenesCompras';
    public $timestamps = false;
    protected $primaryKey = 'IDOrdenCompra';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    protected $casts = [
        "IDOrdenCompra" => "integer",
        "IDUsuario" => "integer",
        "IDProveedor" => "integer",
        "IDMoneda" => "integer",
        "NroOrden" => "integer",
        "Area" => "string",
        "Solicitante" => "string",
        "Fecha" => "datetime",
        "FechaEntrega" => "datetime",
        "Observaciones" => "string",
        "Total" => "float",
        "Estado" => "string",
        "TotalNeto" => "float",
        "TipoDeCambio" => "float"
    ];
    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function supplier()
    {
        return $this->belongsTo(Personas::class, 'IDProveedor', 'IDPersona');
    }

    public function currency(){
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }

}

