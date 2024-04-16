<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Usuario;

class PuntosDeVentaUsuariosAdicionales extends MasterModel
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'PuntosDeVentaUsuariosAdicionales';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDPuntoDeVentaUsuariosAdicionales';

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


    public function additionalUser()
    {
        return $this->belongsTo(UsuariosAdicionales::class, 'IDUsuarioAdicional', 'IDUsuarioAdicional');
    }

    public function salePoint(){
        return $this->belongsTo(PuntosDeVenta::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }
}
