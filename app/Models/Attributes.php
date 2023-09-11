<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attributes extends MasterModel
{
    use HasFactory, SoftDeletes;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    protected $casts = [
        "IDAtributo"    =>  "integer",
        "IDUsuario"     =>  "ingeter",
        "Nombre"        =>  "string",
        "Descripcion"   =>  "string",
        "Activo"        =>  "boolean",
    ];

    const DELETED_AT = 'FechaDeBaja';


    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Atributos';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDAtributo';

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


    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function items(){
        return $this->hasMany(ItemsAttribute::class,'IDAtributo', 'IDAtributo');
    }


    public function scopeDuplicateName($q, $name){
        return $q->where('Nombre', $name);
    }


    public function scopeActive($query)
    {
        return $query->where('Activo', 1);
    }

    public function fromDateTime($value)
    {
        return Carbon::parse(parent::fromDateTime($value))->format('Y-d-m H:i:s');
    }
}