<?php

namespace App\Models;

use App\Models\Inventario;
use App\Models\MasterModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConceptStock extends MasterModel
{
    use HasFactory;

    protected $table = 'StockConceptos';
    protected $guarded = [];
    protected $primaryKey = "IDStockConceptos";
    public $incrementing = true;

    public $timestamps = false;

    protected $casts = [
        'IDStockConceptos' => 'integer',
        'IDConcepto'    => 'integer',
        'IDInventario'  => 'integer',
        'Stock' => 'float',
        'StockMinimo'   => 'integer',
        'Reserva' => 'decimal:4'
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->FechaModificacion = $model->freshTimestamp();
        });
    }

    public function inventory(){
        return $this->hasOne(Inventario::class, 'IDInventario', 'IDInventario');
    }

}
