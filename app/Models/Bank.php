<?php

namespace App\Models;

use Carbon\Carbon;
use App\Models\BaseBank;
use App\Models\BancoBase;
use App\Models\BankDetail;
use App\Models\MasterModel;
use App\Models\SaleCondition;
use App\Models\BankAccountPlan;
use App\Models\Scopes\UserScope;
use App\Models\CollectionPaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /**
     * Get the type of bank.
     */
    protected function Tipo(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => $value == "B" ? "Banco" : "Tarjeta",
        );
    }

    public function getCreatedAtAttribute($date)
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $date)->format('Y-m-d H:i:s');
    }

    public function scopeCheckAccount(Builder $q, array $params){

        $q->where("IDBancoBase",$params["IDBancoBase"])->where("NroCuenta", $params["NroCuenta"]);
        $q->when($params["IDBanco"] ?? null, fn($w) => $w->where("IDBanco", "<>", $params["IDBanco"]));
        
        return $q;
    }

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
