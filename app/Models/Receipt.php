<?php

namespace App\Models;

use App\Casts\ReceiptNumber;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        "Tipo" => "string",
        "Modo" => "string",
        "ImporteTotalNeto" => "float",
        "ImporteTotalBruto" => "float",
        "FechaCAE" => "datetime",
        "FechaAlta" => "datetime"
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

    public function receiptDetail(): HasMany
    {
        return $this->hasMany(ReceiptDetail::class, 'IDComprobante', 'IDComprobante');
    }
}

