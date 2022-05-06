<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsuarioIDP extends Model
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
}
