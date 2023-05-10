<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomRoles extends Model
{
    use HasFactory;

    protected $table = "RolesPersonalizadosUsuariosAdicionales";
    protected $primaryKey = null;
    public $timestams = false;
}
