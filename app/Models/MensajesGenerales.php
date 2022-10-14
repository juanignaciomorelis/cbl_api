<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MensajesGenerales extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'MensajesGenerales';


    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDMensajeGeneral';


    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

}