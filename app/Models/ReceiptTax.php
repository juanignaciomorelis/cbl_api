<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptTax extends MasterModel
{
    use HasFactory;

    protected $table = 'ComprobantesTributos';
    public $timestamps = false;
    protected $primaryKey = 'IDTributo';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'IDComprobante', 'IDComprobante');
    }
}