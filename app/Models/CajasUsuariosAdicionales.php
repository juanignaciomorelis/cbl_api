<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CajasUsuariosAdicionales extends Model
{
    use HasFactory;


    /**
     * Table name.
     * @var string.
     */
    protected $table = 'CajasUsuariosAdicionales';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDCajaUsuarioAdicional';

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


    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function moneda()
    {
        return $this->hasOne(Monedas::class, 'IDMoneda', 'IDMoneda');
    }

    public function caja()
    {
        return $this->belongsTo(Caja::class, 'IDCaja', 'IDCaja');
    }

    public function cajaplandecuenta()
    {
        return $this->hasOne(CajaPlanDeCuenta::class, 'IDCaja', 'IDCaja');
    }
}
