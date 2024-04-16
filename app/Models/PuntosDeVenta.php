<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Usuario;

class PuntosDeVenta extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'PuntosDeVenta';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDPuntoVenta';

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

    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }

    public function salePointAdditionalUser()
    {
        return $this->hasMany(PuntosDeVentaUsuariosAdicionales::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }
}
