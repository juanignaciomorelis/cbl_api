<?php

namespace App\Models;

use App\Models\MasterModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfigPublishIntegration extends MasterModel
{
    use HasFactory;
    
    protected $table = 'ConfiguracionPublicacionIntegracion';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDConfiguracionPublicacionIntegracion';
}
