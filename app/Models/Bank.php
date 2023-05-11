<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class Bank extends Model
{
    use HasFactory;

    protected $table = 'Bancos';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDBanco';
    
    public $incrementing = true;
    
    protected $keyType = 'int';
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
}
