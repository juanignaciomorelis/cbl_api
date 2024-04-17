<?php

namespace App\Models;

use App\Models\CustomRoles;
use Illuminate\Database\Eloquent\Model;
use App\Models\RolesUsuariosAdicionales;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UsuariosAdicionales extends Model
{
    use HasFactory;


    /**
     * Table name.
     * @var string.
     */
    protected $table = 'UsuariosAdicionales';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDUsuarioAdicional';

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

    protected $hidden = [
        'Pwd'
    ];
    
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function permissions(){
        return $this->hasMany(CustomRoles::class, 'IDUsuarioAdicional', 'IDUsuarioAdicional');
    }

    public function roles(){
        return $this->hasMany(RolesUsuariosAdicionales::class, 'IDUsuarioAdicional', 'IDUsuarioAdicional');
    }

    public function actions()
    {
        return $this->hasMany(PermisosUsuariosAdicionales::class, 'IDUsuarioAdicional', 'IDUsuarioAdicional');
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class, 'IdVendedor', 'IDUsuarioAdicional');
    }

    public function salePointAdditionalUser()
    {
        return $this->hasMany(Budget::class, 'IDUsuarioAdicional', 'IDUsuarioAdicional');
    }
}
