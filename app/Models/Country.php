<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Country extends MasterModel
{
    use HasFactory;

    protected $table = 'Paises';
    public $timestamps = false;
    protected $primaryKey = 'IDPais';

    protected $casts = [
        "IDPais" => "integer",
        "Nombre" => "string",
    ];

    public function person(){
        return $this->hasMany(Personas::class, 'IDPais', 'IDPais');
    }
}