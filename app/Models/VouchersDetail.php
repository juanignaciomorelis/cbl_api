<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VouchersDetail extends Model
{
    use HasFactory;
    
    protected $table = 'ComprobantesDetalle';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDDetalle';
}
