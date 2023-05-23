<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrdersDetail extends Model
{
    use HasFactory;
    
    protected $table = 'OrdenesComprasDetalle';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDRemitoDetalle';
}
