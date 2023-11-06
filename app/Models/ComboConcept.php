<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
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
        "IDConceptoItem" => "integer",
        "IDConceptoCombo" => "integer",
    ];

    public function concept(){
        return $this->belongsTo(Concept::class, "IDConceptoCombo", "IDConcepto");
    }

    public function item(){
        return $this->belongsTo(Concept::class, "IDConceptoItem", "IDConcepto");
    }

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }


}
