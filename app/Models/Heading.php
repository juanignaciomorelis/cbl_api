<?php

namespace App\Models;

use App\Models\Inventario;
use App\Models\MasterModel;

use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Heading extends MasterModel
{
    use HasFactory;

    protected $table = 'Rubros';
    protected $guarded = [];
    protected $primaryKey = 'IDRubro';
    public $timestamps = false;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }


    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function scopeActive($query)
    {
        return $query->where('Activo', 1);
    }

    public function scopeSearch($query, $search){
        return $query->where('Nombre', 'like', "%{$search}%");
    }
}
