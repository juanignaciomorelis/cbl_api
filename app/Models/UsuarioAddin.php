<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsuarioAddin extends Model
{
    use HasFactory;

    protected $table = 'UsuarioAddins';

    protected $primaryKey = 'IDUsuarioAddins';

     /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * @var array.
     */
    protected $guarded = [];

    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }
}