<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertasGeneradas extends Model
{
    use HasFactory;

    protected $table = 'AlertasGeneradas';

    protected $primaryKey = 'IDAlertasGeneradas';

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function persona()
    {
        return $this->belongsTo(Personas::class, 'IDPersona', 'IDPersona');
    }

    public function alerta()
    {
        return $this->hasOne(Alertas::class, 'IDAlerta', 'IDAlerta');
    }
}