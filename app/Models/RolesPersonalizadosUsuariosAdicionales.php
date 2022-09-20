<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RolesPersonalizadosUsuariosAdicionales extends Model
{
    use HasFactory;

    protected $table = 'RolesPersonalizadosUsuariosAdicionales';

    public function formulario()
    {
        return $this->hasOne(Formularios::class, 'IDFormulario', 'IDFormulario');
    }

    public function rol()
    {
        return $this->hasOne(Roles::class, 'IDRol', 'IDRol');
    }
}
