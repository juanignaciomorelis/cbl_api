<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    use HasFactory;

    protected $table = 'Integraciones';

    protected $primaryKey = 'IDIntegracion';

    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function parameters()
    {
        return $this->hasMany(IntegrationParameter::class);
    }
}