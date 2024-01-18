<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Builder;

/** 
 * @method static \Illuminate\Database\Eloquent\Builder CheckBankAccount(array $params)
 * The $params accept the following keys: IDPlanDeCuenta, IDBanco
 * @param string $params[]
 */
class BankAccountPlan extends MasterModel
{
    use HasFactory;

    protected $table = 'BancosPlanDeCuenta';

    public $timestamps = false;

    protected $primaryKey = 'IDBancoPlanDeCuenta';

    public $incrementing = true;
    
    protected $keyType = 'int';

    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDBancoPlanDeCuenta" => "integer",
        "IDBanco" => 'integer',
        "IDPlanDeCuenta" => "integer",
        "IDUsuario" => "integer",
    ];

    public function scopeCheckBankAccount(Builder $q, array $params) : Builder {
        
        $q->where('IDPlanDeCuenta', $params["IDPlanDeCuenta"]);
        $q->when($params["IDBanco"] ?? null, fn($q) => $q->where('IDBanco', '<>', $params["IDBanco"]));
        
        return $q;
                    
    }

    public function seatDetails(){
        return $this->hasMany(SeatDetail::class, "IDPlanDeCuenta", "IDPlanDeCuenta");
    }
    
}