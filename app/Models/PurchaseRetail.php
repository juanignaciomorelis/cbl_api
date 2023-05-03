<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRetail extends Model
{
    use HasFactory;
    
    protected $table = 'ComprasDetalle';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDDetalle';
}
