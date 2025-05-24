<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AdditionalAccountPlanConfiguration extends MasterModel
{
    use HasFactory;

    protected $table = 'ConfiguracionPlanCuentaAdicional';

    public $timestamps = false;

    protected $primaryKey = 'IDConfiguracionPlanCuentaAdicional';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    public static function getByJurisdictionId(int $jurisdictionId, string $key = 'Percepciones_IIBB_Efectuadas')
    {
        return self::where('IDEntidad', $jurisdictionId)
            ->where('Clave', $key)
            ->whereNotNull('IDPlanDeCuenta')
            ->first();
    }
}