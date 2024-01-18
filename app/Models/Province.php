<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Province extends MasterModel
{
    use HasFactory;

    protected $table = 'Provincias';
    public $timestamps = false;
    protected $primaryKey = 'IDProvincia';

    protected $casts = [
        "IDProvincia" => "integer",
        "Nombre" => "string",
        "IDPais" => "integer"
    ];

    public function person(){
        return $this->hasMany(Personas::class, 'IDProvincia', 'IDProvincia');
    }
}