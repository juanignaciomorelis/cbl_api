<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Class ExchangeRate
 * @package App\Models
 *
 * @property int $IDCotizacion
 * @property int $IDMonedaBase
 * @property \DateTime $FechaAlta
 * @property int $Anio
 * @property int $Mes
 * @property int $Dia
 * @property float $Cotizacion
 * @property string $Disparador
 * @property string $Observaciones
 * @property bool $CancelaEnMismaMoneda
 */
class ExchangeRate extends MasterModel
{
    use HasFactory;

    protected $table = 'Cotizaciones';
    public $timestamps = false;
    protected $primaryKey = 'IDCotizacion';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
    }

    protected $casts = [
        "FechaAlta" => "datetime",
        "CancelaEnMismaMoneda" => "boolean",
        "Cotizacion" => "float",
    ];
}
