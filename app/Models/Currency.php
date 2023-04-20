<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
//use App\Models\Scopes\UserScope;

class Currency extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Monedas';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDMoneda';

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

    /*public static function booted(): void{
        static::addGlobalScope(new UserScope);
    }*/

    public function user()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function currencybase()
    {
        return $this->belongsTo(CurrencyBase::class, 'IDMonedaBase', 'IDMonedaBase');
    }
}