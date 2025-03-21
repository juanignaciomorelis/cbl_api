<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Integration extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'Integraciones';

    protected $primaryKey = 'IDIntegracion';

    protected $guarded = [];
    
    public static function booted(){
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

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
}