<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsuarioAddin extends Model
{
    use HasFactory;

    protected $table = 'UsuarioAddins';

    protected $primaryKey = 'IDUsuarioAddins';

     /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * @var array.
     */
    protected $guarded = [];

    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }
    
    public function addin()
    {
        return $this->belongsTo(Addin::class, 'IDAddin', 'IDAddin');
    }

    public function scopeActive()
    {
        return $this->where('Activo', 1);
    }
}