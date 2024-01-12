<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class City extends MasterModel
{
    use HasFactory;

    protected $table = 'Ciudades';
    public $timestamps = false;
    protected $primaryKey = 'IDCiudad';

    protected $casts = [
        "IDCiudad" => "integer",
        "Nombre" => "string",
        "CP" => "integer",
        "IDProvincia" => "integer",

    ];

    public function person(){
        return $this->hasMany(Personas::class, 'IDCiudad', 'IDCiudad');
    }
}