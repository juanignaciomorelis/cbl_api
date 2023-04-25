<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Scopes\CountryScope;

class Rounding extends Model
{
    use HasFactory;

    protected $table = 'Redondeos';
    protected $guarded = [];
    protected $primaryKey = 'IDRedondeo';
    public $timestamps = false; 

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
}
