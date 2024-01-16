<?php

namespace App\Models;

use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Concept;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConceptsAttributes extends MasterModel
{
    use HasFactory, SoftDeletes;

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
    
    protected $casts = [
        'IDConceptoAtributo' => 'integer'
    ];

    const DELETED_AT = 'FechaDeBaja';
    const CREATED_AT = 'FechaCreado';
    const UPDATED_AT = 'FechaModificado';


    /**
     * Table name.
     * @var string.
     */
    protected $table = 'ConceptosAtributos';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDConceptosAtributos';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';


    /**
     * @var array.
     */
    protected $guarded = [];


    public function fromDateTime($value)
    {
        return Carbon::parse(parent::fromDateTime($value))->format('Y-d-m H:i:s');
    }

    function concept(){
        return $this->belongsTo(Concept::class, "IDConcepto", "IDConcepto");     
    }
}