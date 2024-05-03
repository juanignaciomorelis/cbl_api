<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceList extends MasterModel
{
    use HasFactory;

    protected $table = 'ListaPrecios';
    protected $guarded = [];
    protected $primaryKey = 'IDListaPrecio';

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }
}
