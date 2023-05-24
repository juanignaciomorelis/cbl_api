<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccountPlan extends Model
{
    use HasFactory;

    protected $table = 'BancosPlanDeCuenta';

    public $timestamps = false;

    protected $primaryKey = 'IDBancoPlanDeCuenta';

    public $incrementing = true;
    
    protected $keyType = 'int';

    protected $guarded = [];
    
    protected $casts = [
        "IDBancoPlanDeCuenta" => "integer",
        "IDBanco" => 'integer',
        "IDPlanDeCuenta" => "integer",
        "IDUsuario" => "integer",
    ];
    
}