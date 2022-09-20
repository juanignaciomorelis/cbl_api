<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Permisos;

class PermisosUsuariosAdicionales extends Model
{
    use HasFactory;

    protected $table = 'PermisosUsuariosAdicionales';

    public function permiso()
    {
        return $this->hasOne(Permisos::class, 'IDPermiso', 'IDPermiso');
    }
}