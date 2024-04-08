<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfigurationIntegration extends Model
{
    use HasFactory;

    protected $table = 'ConfiguracionIntegracion';

    protected $primaryKey = 'IDConfiguracion';

    public function integration()
    {
        return $this->belongsTo(Integration::class, 'IDIntegracion', 'IDIntegracion');
    }
}