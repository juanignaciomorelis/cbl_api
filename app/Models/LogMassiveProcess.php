<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogMassiveProcess extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'LogProcesosMasivos';


    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDProceso';

    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;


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

}