<?php

namespace App\Models;

use App\Models\MasterModel;
use Illuminate\Support\Str;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BaseBank extends MasterModel
{
    use HasFactory;

    protected $table = 'BancosBase';
    
    public $timestamps = false;

    protected $primaryKey = 'IDBancoBase';

    public $incrementing = true;

    protected $keyType = 'int';
    
    /**
     * Get the user's first name.
     */
    protected function Nombre(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => strtoupper($value),
        );
    }

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    public function scopeActive(Builder $q) : Builder{
        return $q->where('Activo', 1);
    }
}