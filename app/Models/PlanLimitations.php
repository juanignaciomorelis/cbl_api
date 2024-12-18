<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Jenssegers\Mongodb\Eloquent\Model;

class PlanLimitations extends Model
{
    use HasFactory;
    protected $connection= 'limitations';
    protected $table = 'plans';
    protected $guarded = [];
}