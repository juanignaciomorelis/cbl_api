<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConceptPrice extends MasterModel
{
    use HasFactory;

    protected $table = 'PreciosConceptos';
    protected $guarded = [];
    protected $primaryKey = 'IDPrecioConcepto';
    public $timestamps = false;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
    
    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->FechaModificacion = $model->freshTimestamp();
        });
    }

    public function listPrice(){
        return $this->hasOne(PriceList::class, "IDListaPrecio", "IDListaPrecios");
    }

    public function concept(){
        return $this->hasOne(Concept::class, "IDConcepto", "IDConceptos");
    }

    public function scopeWhereConcept($q, $id){
        return $q->where("IDConceptos", $id);
    }
}
