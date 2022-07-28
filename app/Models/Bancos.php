<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Usuario;

class Bancos extends Model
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
    protected $table = 'Bancos';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDBanco';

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


    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function bancoplandecuenta()
    {
        return $this->hasOne(BancoPlanDeCuenta::class, 'IDBanco', 'IDBanco');
    }

    public function bancobase()
    {
        return $this->hasOne(BancoBase::class, 'IDBancoBase', 'IDBancoBase');
    }
}
