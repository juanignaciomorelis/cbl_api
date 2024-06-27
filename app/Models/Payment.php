<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $IDPago
 * @property int $IDUsuario
 * @property int $IDPersona
 * @property int $IDMoneda
 * @property string $FechaPago
 * @property string Observaciones
 * @property string $FechaAlta
 * @property string $NroReferencia
 * @property double $ImporteTotal
 * @property string $UsuarioModifica
 * @property int $NroPago
 * @property float $TipoDeCambio
 * @property Usuario $user
 * @property Currency $currency
 * @property Persona $person
 */
class Payment extends MasterModel
{
    use HasFactory;

    protected $table = 'Pagos';

    public $timestamps = false;

    protected $primaryKey = 'IDPago';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];

    protected $with = ['person'];

    protected $casts = [
        "FechaPago" => "datetime",
        "FechaAlta" => "datetime"
    ];

    /**
     * Get the user associated with the model.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    /**
     * Retrieve the currency associated with the model.
     *
     * @return BelongsTo
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }

    /**
     * Get the person associated with the model.
     *
     * @return BelongsTo
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Personas::class, 'IDPersona', 'IDPersona');
    }
}