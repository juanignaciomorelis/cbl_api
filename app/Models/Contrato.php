<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $IDContrato
 * @property int $IDUsuario
 * @property int $IDPersona
 * @property int $IDPlan
 * @property string $FechaInicio
 * @property string $FechaFin
 * @property string $FrecuenciaPago
 * @property string $EstadoContrato
 * @property string $FechaAlta
 * @property string $FechaBaja
 * @property float $Monto
 */
class Contrato extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Contratos';

    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDContrato';

    /**
     * Primary key type.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

    /**
     * @var array.
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'IDContrato' => 'integer',
        'IDUsuario' => 'integer',
        'IDPersona' => 'integer',
        'IDPlan' => 'integer',
        'Monto' => 'float',
        'FechaInicio' => 'datetime',
        'FechaFin' => 'datetime',
        'FechaAlta' => 'datetime',
        'FechaBaja' => 'datetime',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function persona()
    {
        return $this->belongsTo(Personas::class, 'IDPersona', 'IDPersona');
    }

    public function plan()
    {
        return $this->belongsTo(Planes::class, 'IDPlan', 'IDPlan');
    }
}
