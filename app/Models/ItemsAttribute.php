<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Attributes;
use App\Models\Scopes\CountryScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class ItemsAttribute extends MasterModel
{
    use HasFactory, SoftDeletes;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    const DELETED_AT = 'FechaDeBaja';


    /**
     * Table name.
     * @var string.
     */
    protected $table = 'ItemsAtributos';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDItemsAtributos';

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


    public function attribute()
    {
        return $this->belongsTo(Attributes::class, 'IDAtributo', 'IDAtributo');
    }


    public function scopeGetByName($q, $name,$id){
        return $q->where([['Nombre', $name], ['IDAtributo', $id]]);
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