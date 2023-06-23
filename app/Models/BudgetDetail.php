<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;

class BudgetDetail extends MasterModel
{
    use HasFactory;
    
    protected $table = 'PresupuestoDetalle';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDPresupuestoDetalle';
}
