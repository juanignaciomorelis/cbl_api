<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionWithholdings extends MasterModel
{
    use HasFactory;

    protected $table = 'CobranzasRetenciones';
    public $timestamps = false;
    protected $primaryKey = 'IDRetencion';
    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(CollectionModel::class, 'IDCobranza', 'IDCobranza');
    }
}
