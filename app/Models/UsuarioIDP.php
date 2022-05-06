<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use app\Models\Usuario;

class UsuarioIDP extends Model
{
    use HasFactory;

    /**
     * Database connection type.
     * @var string.
     */
    protected $connection = 'sqlsrv';

    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;


    /**
     * Table name.
     * @var string.
     */
    protected $table = 'UsuariosIDP';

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
        'IDUsuarioIDP',
        'IDUsuario',
        'Idp',
        'metadata',
        'ClientID',
        'ClientSecret',
        'Code',
        'RedirectUrl',
        'GranType'
    ];


    public function usuario()
    {
        return $this->belongsTo(Usuario::Class, 'IDUsuario', 'IDUsuario');
    }
}
