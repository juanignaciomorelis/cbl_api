<?php

namespace App\Models;

use App\Models\MasterModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RawsRemoved extends MasterModel
{
    use HasFactory;
    
    protected $table = 'RawsEliminados';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDRawsEliminados';
}
