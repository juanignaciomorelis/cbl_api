<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;

class BudgetDetail extends MasterModel
{
    use HasFactory;
    
    protected $table = 'PresupuestoDetalle';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDPresupuestoDetalle';
    protected $guarded = [];
    protected $casts = [
        "IDPresupuestoDetalle" => "integer",
        "IDPresupuesto" => "integer",
        "Cantidad" => "float",
        "Concepto" => "string",
        "PrecioUnitario" => "float",
        "Iva" => "float",
        "Bonificacion" => "float",
        "IDMoneda" => 'integer',
        "IDConcepto" => "integer",
        "IDTasaIva" => "integer"
    ];

    public function budget(){
        return $this->belongsTo(Budget::class, 'IDPresupuesto', 'IDPresupuesto');
    }

    public function concept(){
        return $this->belongsTo(Concept::class, 'IDConcepto', 'IDConcepto');
    }

    public function currency(){
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }
    
    public function ivaRate(){
        return $this->hasOne(Rate::class, 'IDTasaIva', 'IDTasaIva');
    }
}
