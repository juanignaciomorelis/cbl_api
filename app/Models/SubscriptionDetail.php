<?php

namespace App\Models;

use App\Models\Concept;
use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubscriptionDetail extends Model
{
    use HasFactory;

    protected $table = 'AbonosDetalle';
    protected $guarded = [];
    protected $primaryKey = 'IDDetalle';
    public $timestamps = false; 
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    public function concept(){
        return $this->hasOne(Concept::class, "IDConcepto", "IDConcepto");
    }
}
