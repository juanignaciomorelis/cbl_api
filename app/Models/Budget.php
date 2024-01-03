<?php

namespace App\Models;

use App\Casts\ReceiptNumber;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Budget extends MasterModel
{
    use HasFactory;

    protected $table = 'Presupuestos';
    public $timestamps = false;
    protected $primaryKey = 'IDPresupuesto';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    protected $casts = [
        "IDPresupuesto" => "integer",
        "IDUsuario" => "integer",
        "IDPersona" => "integer",
        "Numero" => ReceiptNumber::class,
        "Nombre" => "string",
        "Descripcion" => "string",
        "FechaAlta" => "datetime",
        "FechaValidez" => "datetime",
        "FormaDePago" => "string",
        "Estado" => "string",
        "Observaciones" => "string",
        "ImporteTotalNeto" => "decimal:2",
        "ImporteTotalBruto" => "decimal:2",
        "UsuarioAlta" => "string",
        "UsuarioModifica" => "string",
        "Tipo" => "integer",
        "IDCondicionVenta" => "integer",
        "IDMoneda" => "integer",
        "TipoDeCambio" => "decimal:2",
        "IdVendedor" => "integer",
    ];

    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function person()
    {
        return $this->belongsTo(Personas::class, 'IDPersona', 'IDPersona');
    }

    public function currency(){
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }

    public function seller(){
        return $this->belongsTo(UsuariosAdicionales::class, 'IdVendedor', 'IDUsuarioAdicional');
    }

    public function saleCondition(){
        return $this->belongsTo(SaleCondition::class, 'IDCondicionVenta', 'IDCondicionVenta');
    }
    public function budgetDetails(){
        return $this->hasMany(BudgetDetail::class, 'IDPresupuesto', 'IDPresupuesto');
    }
}