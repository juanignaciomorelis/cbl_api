<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RolesUsuariosAdicionales extends Model
{
    use HasFactory;

    protected $table = 'RolesUsuariosAdicionales';
    
    protected $primaryKey = 'IDRol';

    protected $keyType = 'int';

    public function rol()
    {
        return $this->hasOne(Roles::class, 'IDRol', 'IDRol');
    }
}
