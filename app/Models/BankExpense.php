<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;

class BankExpense extends MasterModel
{
    use HasFactory;

    protected $table = 'GastosBancarios';

    public $timestamps = false;

    protected $primaryKey = 'IDGastosBancarios';

    public $incrementing = true;
    
    protected $keyType = 'int';

    protected $guarded = [];
    
    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }
    
    protected $casts = [
        "IDGastosBancarios" => "integer",
        "IDUsuario" => 'integer',
        "FechaAlta" => "datetime",
        "IDBanco" => "integer",
        "Fecha" => "datetime",
        "Concepto" => 'string',
        "Importe" => "float",
        "IVA" => "float",
        "Debito" => "float",
        "Credito" => "float",
        "IIBB" => "float",
        "Otros" => "float",
        "Importe21" => "float",
        "CreditoComputable" => "float",
        "PercepcionIVA" => "float",
        "SIRCREB" => "float",
        "Importe10" => "float",
        "TotalImportes" => "float",
        "Intereses" => "float",
        "ImpuestosYSellos" => "float"
    ];
}
