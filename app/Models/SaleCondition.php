<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class SaleCondition extends MasterModel
{
    use HasFactory;

    protected $table = 'CondicionesVentas';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDCondicionVenta';
    
    public $incrementing = true;
    
    protected $keyType = 'int';
    
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDCondicionVenta" => "integer",
        "IDUsuario" => 'integer',
        "Activa" => "boolean",
        "FechaAlta" => "datetime",
        "Nombre" => "string",
        "CobranzaAutomatica" => "boolean",
        "IDCaja" => "integer",
        "IDBanco" => "integer",
        "FormaDePago" => "string",
        "PorDefecto" => "boolean"
    ];

    public function budgets()
    {
        return $this->hasMany(Budget::class, 'IDCondicionVenta', 'IDCondicionVenta');
    }

}