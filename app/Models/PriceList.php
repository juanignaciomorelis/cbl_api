<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceList extends Model
{
    use HasFactory;

    protected $table = 'ListaPrecios';
    protected $guarded = [];
    protected $primaryKey = 'IDListaPrecio';
}
