<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Jenssegers\Mongodb\Eloquent\Model;

class UserLimitations extends Model
{
    use HasFactory;
    protected $connection= 'limitations';
    protected $collection = 'users';
    protected $guarded = [];
}