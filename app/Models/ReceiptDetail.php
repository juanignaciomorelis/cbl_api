<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ReceiptDetail
 * @package App\Models
 *
 * @property int $IDDetalle
 * @property int $IDComprobante
 * @property int $IDConcepto
 * @property int $IDAbono
 * @property int $IDPlanDeCuenta
 * @property int $IDMoneda
 * @property int $IDCategoria
 * @property int $IDInventario
 * @property float $PrecioUnitario
 * @property float $Cantidad
 * @property float $Iva
 * @property float $Bonificacion
 * @property string $Concepto
 */
class ReceiptDetail extends MasterModel
{
    use HasFactory;

    protected $table = 'ComprobantesDetalle';
    public $timestamps = false;
    protected $primaryKey = 'IDDetalle';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
    }

    protected $casts = [
        "IDComprobante" => "integer",
        "IDConcepto" => "integer",
        "IDAbono" => "integer",
        "IDPlanDeCuenta" => "integer",
        "IDMoneda" => "integer",
        "IDCategoria" => "integer",
        "IDInventario" => "integer",
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'IDComprobante', 'IDComprobante');
    }

    public function conceptModel(): BelongsTo
    {
        return $this->belongsTo(Concept::class, 'IDConcepto', 'IDConcepto');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'IDAbono', 'IDAbono');
    }

    public function accountPlan(): BelongsTo
    {
        return $this->belongsTo(PlanDeCuenta::class, 'IDPlanDeCuenta', 'IDPlanDeCuenta');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'IDCategoria', 'IDCategoria');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventario::class, 'IDInventario', 'IDInventario');
    }
}

