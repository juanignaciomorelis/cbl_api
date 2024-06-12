<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $IDStockConceptos
 * @property int $IDConcepto
 * @property int $IDInventario
 * @property float $Stock
 * @property int $StockMinimo
 * @property float $Reserva
 * @property string $FechaModificacion
 * @property Concept $concept
 * @property Inventario $inventory
 */
class StockConcept extends MasterModel
{
    use HasFactory;

    protected $table = 'StockConceptos';

    protected $primaryKey = 'IDStockConceptos';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $casts = [
        'IDConcepto' => 'integer|exists:Conceptos,IDConcepto',
        'IDInventario' => 'integer|exists:Inventarios,IDInventario',
        'Stock' => 'float',
        'StockMinimo' => 'integer',
        'Reserva' => 'float',
        'FechaModificacion' => 'datetime',
    ];

    protected $fillable = [
        'IDConcepto',
        'IDInventario',
        'Stock',
        'StockMinimo',
        'Reserva',
        'FechaModificacion',
    ];

    public function concept(): BelongsTo
    {
        return $this->belongsTo(Concept::class, 'IDConcepto', 'IDConcepto');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventario::class, 'IDInventario', 'IDInventario');
    }
}
