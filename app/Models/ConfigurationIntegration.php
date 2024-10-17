<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfigurationIntegration extends Model
{
    use HasFactory;

    protected $table = 'ConfiguracionIntegracion';

    protected $primaryKey = 'IDConfiguracion';

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    public function integration()
    {
        return $this->belongsTo(Integration::class, 'IDIntegracion', 'IDIntegracion');
    }
}