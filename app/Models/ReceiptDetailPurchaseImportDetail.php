<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptDetailPurchaseImportDetail extends MasterModel
{
    protected $table = 'ComprobantesDetalleComprasImportacionDetalle';
    public $timestamps = false;
    protected $primaryKey = 'IDComprobanteComprasImportacionDetalle';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
    }

    public function purchaseImportDetail(): BelongsTo
    {
        return $this->belongsTo(PurchaseImportDetail::class, 'IDComprasImportacionDetalle', 'IDComprasImportacionDetalle');
    }

    public function receiptDetail(): BelongsTo
    {
        return $this->belongsTo(ReceiptDetail::class, 'IDComprobanteDetalle', 'IDComprobanteDetalle');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'IDComprobante', 'IDComprobante');
    }
}