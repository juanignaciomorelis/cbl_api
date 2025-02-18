<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Scopes\CountryScope;

class Rate extends MasterModel
{
    use HasFactory;

    protected $table = 'TasasIva';

    public $timestamps = false;

    protected $primaryKey = 'IDTasaIva';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];

    protected $casts = [
        "IDTasaIva" => "integer",
        "Iva" => 'float',
        "IvaDetalle" => "string"
    ];

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
}