<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceHistorical extends Model
{
    use HasFactory;

    protected $table = 'PreciosHistorial';
    protected $guarded = [];
    protected $primaryKey = 'IDHistorial';
    public $timestamps = false;
}
