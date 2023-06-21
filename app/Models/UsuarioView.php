<?php

namespace App\Models;

use App\Models\Monedas;
use App\Models\ConfiguracionUsuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;



class UsuarioView extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'UsuariosView';
    protected $hidden = [
        'Pwd'
    ];

    public function usuarioconfirmacion()
    {
    return $this->hasOne(UsuariosConfirmacion::class, 'IDUsuario', 'IDUsuario');
    }

    public function plan(){
        return $this->hasOne(PlanesPagos::class, "IDUsuario", "IDUsuario");
    }

    public function currencies(){
        return $this->hasOne(Monedas::class, "IDUsuario", "IDUsuario");
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function config()
    {
        return $this->hasMany(ConfiguracionUsuario::class, 'IDUsuario', 'IDUsuario');
    }

}
