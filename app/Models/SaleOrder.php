<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $IDOrdenVenta
 * @property int $IDUsuario
 * @property int $IDPersonaComprador
 * @property int $IDIntegracion
 * @property string $NroOrden
 * @property string $FechaCreacion
 * @property string $FechaVencimiento
 * @property string $FechaModificacion
 * @property string $Estado
 * @property float $PrecioTotal
 * @property float $PrecioEnvio
 * @property float $DescuentoTotal
 * @property int $IDComprobante
 * @property string $MetodoPago
 * @property string $Observaciones
 * @property string $NombreComprador
 * @property string $ApellidoComprador
 * @property string $MailComprador
 * @property string $ApodoComprador
 * @property string $EstadoEnvio
 * @property int $IDShipping
 * @property int $IDPack
 * @property string $FechaAlta
 * @property int $IDMoneda
 * @property float $TipoDeCambio
 * @property string $TipoEnvio
 * @property string $Origen
 * @property int $IDInventario
 * @property string $NroRefExterna
 * @property int $IDVendedor
 * @property string $NroOrdenVisible
 * @property string $EstadoWMS
 * @property Usuario $user
 * @property Personas $buyerPerson
 * @property Integration $integration
 * @property Inventario $inventory
 */
class SaleOrder extends MasterModel
{
    use HasFactory;

    protected $table = 'OrdenVenta';

    public $timestamps = false;

    protected $primaryKey = 'IDOrdenVenta';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];

    protected $fillable = [
        "IDOrdenVenta",
        "IDUsuario",
        "IDPersonaComprador",
        "IDIntegracion",
        "NroOrden",
        "FechaCreacion",
        "FechaVencimiento",
        "FechaModificacion",
        "Estado",
        "PrecioTotal",
        "PrecioEnvio",
        "DescuentoTotal",
        "IDComprobante",
        "MetodoPago",
        "Observaciones",
        "NombreComprador",
        "ApellidoComprador",
        "MailComprador",
        "ApodoComprador",
        "EstadoEnvio",
        "IDShipping",
        "IDPack",
        "FechaAlta",
        "IDMoneda",
        "TipoDeCambio",
        "TipoEnvio",
        "Origen",
        "IDInventario",
        "NroRefExterna",
        "IDVendedor",
        "NroOrdenVisible",
        "EstadoWMS",
    ];

    protected $casts = [
        'FechaCreacion' => 'datetime',
        'FechaVencimiento' => 'datetime',
        'FechaModificacion' => 'datetime',
        'FechaAlta' => 'datetime',
        'IDUsuario' => 'integer',
        'IDPersonaComprador' => 'integer',
        'IDIntegracion' => 'integer',
        'IDComprobante' => 'integer',
        'IDShipping' => 'integer',
        'IDPack' => 'integer',
        'IDMoneda' => 'integer',
        'IDInventario' => 'integer',
        'IDVendedor' => 'integer',
    ];

    /**
     * @return void
     */
    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    /**
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario');
    }

    /**
     * @return BelongsTo
     */
    public function buyerPerson(): BelongsTo
    {
        return $this->belongsTo(Personas::class, 'IDPersonaComprador')
            ->where('Tipo', 'C');
    }

    /**
     * @return BelongsTo
     */
    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class, 'IDIntegracion');
    }

    /**
     * @return BelongsTo
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventario::class, 'IDInventario');
    }

    /**
     * @return BelongsTo
     */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'IDComprobante', 'IDComprobante');
    }

    public function saleOrderDetail(): HasMany
    {
        return $this->hasMany(SaleOrderDetail::class, 'IDOrdenVenta', 'IDOrdenVenta');
    }
}