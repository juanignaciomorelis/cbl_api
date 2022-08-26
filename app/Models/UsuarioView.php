<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class UsuarioView extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'UsuariosView';

    public function usuarioconfirmacion()
    {
    return $this->hasOne(UsuariosConfirmacion::class, 'IDUsuario', 'IDUsuario');
    }



}
