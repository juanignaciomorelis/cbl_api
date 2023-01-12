<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntegrationParameter extends Model
{
    use HasFactory;

    protected $table = 'ParametrosIntegracion';

    protected $primaryKey = 'IDParametroIntegracion';

    public function integration()
    {
        return $this->belongsTo(Integration::class, 'IDIntegracion', 'IDIntegracion');
    }
}