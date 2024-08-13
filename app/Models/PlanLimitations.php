<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanLimitations extends Model
{
    use HasFactory;
    protected $connection= 'limitations';
    protected $table = 'plans';
    protected $guarded = [];
}