<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Casts\SalePoint as SalePointCast;

class SalePoint extends MasterModel
{
    use HasFactory;

    protected $table = 'PuntosDeVenta';
    public $timestamps = false;
    protected $primaryKey = 'IDPuntoVenta';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    protected $casts = [
        "Punto" => SalePointCast::class
    ];
    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }

    public function salePointAdditionalUser()
    {
        return $this->hasMany(SalePointsAdditionalUsers::class, 'IDPuntoVenta', 'IDPuntoVenta');
    }
}
