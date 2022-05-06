<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use app\Models\Usuario;

class UsuarioJWT extends Model
{
    use HasFactory;

    /**
     * Database connection type.
     * @var string.
     */
    protected $connection = 'sqlsrv';

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'UsuariosJwt';

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDUsuario';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * Fields massive assign.
     * @var array.  
     */
    protected $fillable = [
        'IDUsuario',
        'Jwt',
        'ExpireIn'
    ];


    public function usuario()
    {
        return $this->belongsTo(Usuario::Class, 'IDUsuario', 'IDUsuario');
    }
}
