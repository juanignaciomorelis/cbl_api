<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Scopes\CountryScope;

class SeatDetail extends Model
{
    use HasFactory;

    protected $table = 'AsientoDetalle';

    public $timestamps = false;

    protected $primaryKey = 'IDAsientoParte';

    public $incrementing = true;
    
    protected $keyType = 'int';

    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
    }
    
    protected $casts = [
        "IDAsientoParte" => "integer",
        "IDAsiento" => 'integer',
        "IDPlanDeCuenta" => "integer",
        "TipoDeAsiento" => "string",
        "Importe" => "float",
        "IDCategoria" => 'integer'
    ];
    
    /*public function seat() {
        return $this->belongsTo(Seat::class, 'IDAsiento', 'IDAsiento');
    }*/
}
