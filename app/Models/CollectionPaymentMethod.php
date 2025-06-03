<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionPaymentMethod extends MasterModel
{
    use HasFactory;

    protected $table = 'CobranzasFormasDePago';
    public $timestamps = false;
    protected $primaryKey = 'IDForma';
    protected $guarded = [];

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    protected $casts = [
        "IDForma" => "integer",
        "IDCobranza" => 'integer',
        "Importe" => "float",
        "IDCheque" => 'integer',
        "IDBanco" => "integer",
        "IDNotaCredito" => "integer",
        "IDCaja" => "integer",
        "IDMoneda" => "integer",
        "IDComprobanteAsociado" => "integer",
        "IDPagoACuenta" => "integer"
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(CollectionModel::class, 'IDCobranza', 'IDCobranza');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'IDComprobanteAsociado', 'IDComprobante');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'IDBanco', 'IDBanco');
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'IDCaja', 'IDCaja');
    }

    public function check(): BelongsTo
    {
        return $this->belongsTo(Check::class, 'IDCheque', 'IDCheque');
    }
}
