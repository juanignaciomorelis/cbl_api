<?php

namespace App\Models;

use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IntegrationPubConfig extends Model
{
    use HasFactory;

    const UPDATED_AT = 'FechaModificacion';

    protected $table = 'ConfiguracionPublicacionIntegracion';
    protected $guarded = [];
    protected $primaryKey = 'IDConfiguracionPublicacionIntegracion';

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
    public function integration()
    {
        return $this->belongsTo(Integration::class, 'IDIntegracion', 'IDIntegracion');
    }
}