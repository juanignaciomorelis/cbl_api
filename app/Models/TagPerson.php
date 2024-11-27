<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TagPerson extends MasterModel
{
    use HasFactory;

    protected $table = 'TagsPersonas';
    public $timestamps = false;
    protected $primaryKey = 'IDTagPersona';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
    }
}