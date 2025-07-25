<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TokenV2 extends MasterModel
{
    use HasFactory;

    protected $table = 'TokenV2';

    public $timestamps = false;

    protected $primaryKey = 'IDToken';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];
}