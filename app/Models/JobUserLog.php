<?php

namespace App\Models;

use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Jenssegers\Mongodb\Eloquent\Model;

class JobUserLog extends Model
{
    use HasFactory;
    protected $connection= 'jobs';
    protected $table = 'job_user_logs';
    protected $guarded = [];
}