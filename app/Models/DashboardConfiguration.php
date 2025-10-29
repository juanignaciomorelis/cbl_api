<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Jenssegers\Mongodb\Eloquent\Model;
use Carbon\Carbon;

class DashboardConfiguration extends Model
{
    use HasFactory;
    
    protected $connection = 'dashboard';
    protected $collection = 'users';
    protected $guarded = [];
    public $timestamps = true;
    
    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'userId' => 'integer',
        'parentId' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    /**
     * Get the table name for the model.
     *
     * @return string
     */
    public function getTable()
    {
        return $this->collection ?? parent::getTable();
    }
}

