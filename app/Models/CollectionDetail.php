<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CollectionDetail extends MasterModel
{
    use HasFactory;

    protected $table = 'CobranzasDetalle';
    public $timestamps = false;
    protected $primaryKey = 'IDDetalle';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
}