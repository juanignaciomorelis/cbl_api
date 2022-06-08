<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequestAdminLog extends Model
{
      use HasFactory;

    /**
     * Database connection type.
     * @var string.
     */
    protected $connection = 'sqlsrv';

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'RequestAdminLog';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = true;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'id';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';


    /**
     * @var array.
     */
    protected $guarded = [];

}
