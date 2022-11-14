<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormulariosRoles extends Model
{
    use HasFactory;

    protected $table = 'FormulariosRoles';

    protected $primaryKey = 'IDFormulario';

    protected $keyType = 'int';
    
    public function rol()
    {
        return $this->hasOne(Roles::class, 'IDRol', 'IDRol');
    }

    public function formulario()
    {
        return $this->hasOne(Formularios::class, 'IDFormulario', 'IDFormulario');
    }
}