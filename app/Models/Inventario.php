<?php

namespace App\Models;

use App\Models\Usuario;
use App\Models\MasterModel;
use App\Models\PuntosDeVenta;
use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Inventario extends MasterModel
{
    use HasFactory;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Inventarios';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDInventario';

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

    public function puntoDeVenta()
    {
        return $this->belongsTo(PuntosDeVenta::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }


    public function scopeActive($query)
    {
        return $query->where('Activo', 1);
    }
    
}
