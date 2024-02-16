<?php

namespace App\Models;

use App\Models\MasterModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BancoBase extends MasterModel
{
    use HasFactory;

    protected $table = 'BancosBase';
    public $timestamps = false;
    protected $primaryKey = 'IDBancoBase';
    protected $guarded = [];


    public function bancos()
    {
        return $this->belongsTo(Bancos::class, 'IDBancoBase', 'IDBancoBase');
    }
}
