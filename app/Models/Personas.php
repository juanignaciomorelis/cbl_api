<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Compras;
use App\Models\AlertasGeneradas;

class Personas extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Personas';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDPersona';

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

    public function compras()
    {
        return $this->hasMany(Compras::class, 'IDPersona', 'IDPersona');
    }

    public function alertasgeneradas()
    {
        return $this->hasMany(AlertasGeneradas::class, 'IDPersona', 'IDPersona');
    }

    public function budget()
    {
        return $this->hasMany(Budget::class, 'IDPersona', 'IDPersona');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'IDCiudad', 'IDCiudad');
    }

    public function province()
    {
        return $this->belongsTo(Province::class, 'IDProvincia', 'IDProvincia');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'IDPais', 'IDPais');
    }
}