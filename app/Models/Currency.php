<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class Currency extends MasterModel
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Monedas';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDMoneda';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';


    /**
     * @var array.
     */
    protected $guarded = [];

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

     protected $casts = [
        "IDMoneda" => "integer",
        "IDUsuario" => 'integer',
        "IDMonedaBase" => "integer",
        "PorDefecto" => "boolean",
        "Activa" => "boolean",
        "FechaAlta" => "datetime",
        "FechaModificacion" => "datetime"
    ];
    
    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function currencybase()
    {
        return $this->belongsTo(CurrencyBase::class, 'IDMonedaBase', 'IDMonedaBase');
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class, 'IDMoneda', 'IDMoneda');
    }

    public function budgetDetail()
    {
        return $this->hasMany(BudgetDetail::class, 'IDMoneda', 'IDMoneda');
    }
}