<?php

namespace App\Models;

use App\Models\Scopes\UserScope;
use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Planes extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Planes';

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDPlan';

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
}
