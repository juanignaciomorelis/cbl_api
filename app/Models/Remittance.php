<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $IDRemito
 * @property int $IDUsuario
 * @property int $IDPersona
 * @property int $IDPuntoVenta
 * @property int $IDPersonaDomicilio
 * @property string $FechaRemito
 * @property string $CondicionVenta
 * @property int $Numero
 * @property string $FechaAlta
 * @property string $Observaciones
 * @property string $Transporte
 * @property string $UsuarioAlta
 * @property string $UsuarioModifica
 * @property int $IDComprobante
 * @property int $IDPresupuesto
 * @property float $TipoDeCambio
 * @property Usuario $usuario
 * @property Persona $persona
 *
 */
class Remittance extends MasterModel
{
    use HasFactory;

    protected $table = 'remitos';

    protected $primaryKey = 'IDRemito';

    public $timestamps = false;

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];

    protected $with = ['user', 'person'];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    protected $fillable = [
        'IDUsuario',
        'IDPersona',
        'IDPuntoVenta',
        'IDPersonaDomicilio',
        'FechaRemito',
        'CondicionVenta',
        'Numero',
        'FechaAlta',
        'Observaciones',
        'Transporte',
        'UsuarioAlta',
        'UsuarioModifica',
        'IDComprobante',
        'IDPresupuesto',
        'TipoDeCambio',
    ];

    /**
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function person()
    {
        return $this->belongsTo(Personas::class, 'IDPersona', 'IDPersona');
    }
}