<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleOrderDetail extends Model
{
    use HasFactory;
    
    protected $table = 'OrdenVentaDetalle';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDOrdenVentaDetalle';
}
