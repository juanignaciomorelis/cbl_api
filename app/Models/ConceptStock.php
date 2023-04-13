<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConceptStock extends Model
{
    use HasFactory;

    protected $table = 'StockConceptos';
    protected $guarded = [];
    protected $primaryKey = "IDStockConceptos";
    public $incrementing = true;

    public $timestamps = false;

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->FechaModificacion = $model->freshTimestamp();
        });
    }
}
