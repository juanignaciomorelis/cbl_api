<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Addin extends MasterModel
{
    use HasFactory;
    
    protected $table = 'Addins';
    protected $primaryKey = 'IDAddin';
    protected $keyType = 'int';
    protected $guarded = [];
    public $incrementing = true;
    public $timestamps = false;

}