<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionModel extends MasterModel
{
    protected $table = 'Cobranzas';
    public $timestamps = false;
    protected $primaryKey = 'IDCobranza';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    protected $casts = [
        'FechaCobranza' => 'datetime',
    ];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    public function collectionDetails(): HasMany
    {
        return $this->hasMany(CollectionDetail::class, 'IDCobranza', 'IDCobranza');
    }

    public function collectionPaymentMethod(): HasMany
    {
        return $this->hasMany(CollectionPaymentMethod::class, 'IDCobranza', 'IDCobranza');
    }

    public function collectionWithholdings()
    {
        return $this->hasMany(CollectionWithholdings::class, 'IDCobranza', 'IDCobranza');
    }

    public function salesPoint(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PuntosDeVenta::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }
}