<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class AdminTasks extends MasterModel
{
    use HasFactory;
    
    protected $table = 'TareasAdmin';
    public $timestamps = false;
    protected $primaryKey = 'IDTareaAdmin';
    protected $guarded = [];
    
    protected $casts = [
        "IDTareaAdmin" => "integer",
        "IDUsuario" => 'integer',
        "Tipo" => "string",
        "Fecha" => "datetime",
        "Usuario" => "string",
        "ComentarioInt" => "string",
        "ComentarioExt" => "string"
    ];
}