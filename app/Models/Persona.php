<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Persona extends MasterModel
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Personas';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDPersona';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';


    /**
     * @var array.
     */
    protected $guarded = [];

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'IDPais', 'IDPais');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'IDProvincia', 'IDProvincia');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'IDCiudad', 'IDCiudad');
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class, 'IDListaPrecio', 'IDListaPrecio');
    }

    public function scopeUser($q){
        return $q->where('IDUsuario', JWTAuth::id());
    }

    public function scopeProvider($q){
        return $q->where('Tipo', "P");
    }

    public function scopeClient($q){
        return $q->where('Tipo', "C");
    }

    public function scopeSearch($query, $search)
    {
        return $query->where('RazonSocial', 'like', "%{$search}%")
                    ->orWhere('Codigo', $search)
                    ->orWhere('NroDocumento', 'like', "%{$search}%")
                    ->orWhere('NombreFantansia', 'like', "%{$search}%");
    }

    public function scopePerson($q, $id){
        return $q->where('IDPersona', $id);
    }
}
