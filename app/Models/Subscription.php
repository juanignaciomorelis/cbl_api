<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Subscription extends MasterModel
{
    use HasFactory;

    protected $table = 'Abonos';
    protected $guarded = [];
    protected $primaryKey = 'IDAbono';
    public $timestamps = false; 

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    public function detailsSubscriptions(){
        return $this->hasMany(SubscriptionDetail::class, "IDAbono", "IDAbono");
    }
}
