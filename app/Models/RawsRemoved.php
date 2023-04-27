<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RawsRemoved extends Model
{
    use HasFactory;
    
    protected $table = 'RawsEliminados';
    
    public $timestamps = false;
    
    protected $primaryKey = 'IDRawsEliminados';
}
