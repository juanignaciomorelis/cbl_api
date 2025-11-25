<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionDetail extends MasterModel
{
    use HasFactory;

    protected $table = 'CobranzasDetalle';
    public $timestamps = false;
    protected $primaryKey = 'IDDetalle';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(CollectionModel::class, 'IDCobranza', 'IDCobranza');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'IDComprobante', 'IDComprobante');
    }
}