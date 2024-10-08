<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseImportDetail extends MasterModel
{
    protected $table = 'ComprasImportacionDetalle';
    public $timestamps = false;
    protected $primaryKey = 'IDComprasImportacionDetalle';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
    }

    public function dispatch(): BelongsTo
    {
        return $this->belongsTo(Dispatch::class, 'IDDespacho', 'IDDespacho');
    }
}