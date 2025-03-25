<?php

namespace App\Models;

use App\Casts\ReceiptNumber;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Receipt
 * @package App\Models
 *
 * @property int $IDComprobante
 * @property int $IDPresupuesto
 * @property int $IDUsuario
 * @property int $IDPersona
 * @property int $IDMoneda
 * @property int $IDPuntoVenta
 * @property ReceiptNumber $Numero
 * @property \DateTime $FechaComprobante
 * @property \DateTime $FechaVencimiento
 * @property string $Tipo
 * @property string $Modo
 * @property float $ImporteTotalNeto
 * @property float $ImporteTotalBruto
 * @property float $TipoDeCambio
 * @property \DateTime $FechaCAE
 * @property \DateTime $FechaAlta
 * @property \DateTime $FechaModificacion
 */
class Receipt extends MasterModel
{
    use HasFactory;

    protected $table = 'Comprobantes';
    public $timestamps = false;
    protected $primaryKey = 'IDComprobante';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    protected $casts = [
        "IDPresupuesto" => "integer",
        "IDUsuario" => "integer",
        "IDPersona" => "integer",
        "IDMoneda" => "integer",
        "IDPuntoVenta" => "integer",
        "Numero" => ReceiptNumber::class,
        "FechaComprobante" => "datetime",
        "FechaVencimiento" => "datetime",
        "Tipo" => "string",
        "Modo" => "string",
        "ImporteTotalNeto" => "float",
        "ImporteTotalBruto" => "float",
        "FechaCAE" => "datetime",
        "FechaAlta" => "datetime",
        "FechaModificacion" => "datetime",
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Personas::class, 'IDPersona', 'IDPersona');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }

    public function salePoint(): BelongsTo
    {
        return $this->belongsTo(SalePoint::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }

    public function additionalUser(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'IDUsuarioAdicional', 'IDUsuario');
    }

    public function saleOrder(): BelongsTo
    {
        return $this->belongsTo(SaleOrder::class, 'IDOrdenVenta', 'IDOrdenVenta');
    }

    public function saleCondition(): BelongsTo
    {
        return $this->belongsTo(SaleCondition::class, 'IDCondicionVenta', 'IDCondicionVenta');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventario::class, 'IDInventario', 'IDInventario');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(UsuariosAdicionales::class, 'IDVendedor', 'IDUsuarioAdicional');
    }

    public function receiptDetails(): HasMany
    {
        return $this->hasMany(ReceiptDetail::class, 'IDComprobante', 'IDComprobante');
    }

    public function receiptTaxes(): HasMany
    {
        return $this->hasMany(ReceiptTax::class, 'IDComprobante', 'IDComprobante');
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class, 'IDIntegracion', 'IDIntegracion');
    }

    public function associatedReceipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'IDComprobante', 'IDComprobanteAsociado');
    }

    public function receiptDetailPurchaseImportDetail(): HasMany
    {
        return $this->hasMany(ReceiptDetailPurchaseImportDetail::class, 'IDComprobante', 'IDComprobante');
    }

    public function originPos(): BelongsTo
    {
        return $this->belongsTo(OriginPos::class, 'IDOrigenPos', 'ID');
    }
}

