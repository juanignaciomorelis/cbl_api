<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;

class CurrencyBase extends MasterModel
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'MonedasBase';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDMonedaBase';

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
    
    protected $casts = [
        "IDMonedaBase" => "integer",
        "CodigoMoneda" => 'string',
        "Descripcion" => "string",
        "IDAfip" => "string",
        "Activo" => "boolean",
        "CodigoISO" => "string"
    ];
    
    public function currency()
    {
        return $this->belongsToMany(Currency::class, 'IDMonedaBase', 'IDMonedaBase');
    }
}
