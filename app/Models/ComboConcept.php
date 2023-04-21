<?php

namespace App\Models;

use App\Models\MasterModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ComboConcept extends MasterModel
{
    use HasFactory;

    protected $table = 'ComboConceptos';
    protected $guarded = [];
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;
    
    protected $casts =[
        "Cantidad" => "double",
    ];

    public function concept(){
        return $this->belongsTo(Concept::class, "IDConceptoCombo", "IDConcepto");
    }


}
