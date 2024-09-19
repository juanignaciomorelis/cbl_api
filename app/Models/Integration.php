<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Integration extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'Integraciones';

    protected $primaryKey = 'IDIntegracion';

    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function parameters()
    {
        return $this->hasMany(IntegrationParameter::class, 'IDIntegracion', 'IDIntegracion');
    }

    public function configuration()
    {
        return $this->hasMany(ConfigurationIntegration::class, 'IDIntegracion', 'IDIntegracion');
    }

    public static function booted(){
        static::addGlobalScope(new CountryScope);
    }
}