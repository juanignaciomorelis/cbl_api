<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Training extends MasterModel
{
    use HasFactory;

    protected $table = 'Capacitaciones';

    public $timestamps = false;

    protected $primaryKey = 'IDCapacitacion';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
}
