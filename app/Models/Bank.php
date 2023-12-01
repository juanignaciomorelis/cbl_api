<?php

namespace App\Models;

use App\Models\BancoBase;
use App\Models\BankDetail;
use App\Models\MasterModel;
use App\Models\SaleCondition;
use App\Models\BankAccountPlan;
use App\Models\Scopes\UserScope;
use App\Models\CollectionPaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Bank extends MasterModel
{
    use HasFactory;

    protected $table = 'Bancos';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDBanco';

    protected $guarded = [];
 
    public static function booted(): void{
        static::addGlobalScope(new UserScope);
    }

    protected $casts = [
        "IDBanco" => "integer",
        "IDUsuario" => 'integer',
        "Activo" => "boolean",
        "FechaAlta" => "datetime",
        "SaldoInicial" => "float",
        "IDBancoBase" => "integer",
        "IDMoneda" => "integer",
        "SaldoActual" => "float",
        "FechaBaja" => "datetime",
    ];

    public function baseBank(){
        return $this->belongsTo(BancoBase::class, 'IDBancoBase', 'IDBancoBase');
    }

    public function bankExpenses(){
        return $this->hasMany(BankExpense::class, 'IDBanco', 'IDBanco');
    }

    public function bankDetails(){
        return $this->hasMany(BankDetail::class, 'IDBanco', 'IDBanco');
    }

    public function paymentMethods(){
        return $this->hasMany(PaymentMethod::class, 'IDBanco', 'IDBanco');
    }

    public function collectionsPaymentMethods(){
        return $this->hasMany(CollectionPaymentMethod::class, 'IDBanco', 'IDBanco');
    }

    public function salesConditions(){
        return $this->hasMany(SaleCondition::class, 'IDBanco', 'IDBanco');
    }

    public function bankAccountPlan(){
        return $this->hasOne(BankAccountPlan::class, 'IDBanco', 'IDBanco');
    }

    public function currency(){
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }
    
}
