<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterModel;

class ConfigPublishIntegration extends MasterModel
{
    use HasFactory;
    
    protected $table = 'ConfiguracionPublicacionIntegracion';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDConfiguracionPublicacionIntegracion';
}
