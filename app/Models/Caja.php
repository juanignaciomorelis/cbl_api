<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Caja extends Model
{
    use HasFactory;


    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Cajas';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDCaja';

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

    protected $casts = [
        "FechaArqueo" => "datetime",
    ];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }


    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function moneda()
    {
        return $this->hasOne(Monedas::class, 'IDMoneda', 'IDMoneda');
    }

    public function cajaplandecuenta()
    {
        return $this->hasOne(CajaPlanDeCuenta::class, 'IDCaja', 'IDCaja');
    }
}
