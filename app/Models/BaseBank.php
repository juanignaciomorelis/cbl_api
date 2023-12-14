<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\MasterModel;
use Illuminate\Database\Eloquent\Model;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Builder;

class BaseBank extends MasterModel
{
    use HasFactory;

    protected $table = 'BancosBase';
    
    public $timestamps = false;

    protected $primaryKey = 'IDBancoBase';

    public $incrementing = true;

    protected $keyType = 'int';
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    public function scopeActive(Builder $q) : Builder{
        return $q->where('Activo', 1);
    }
}