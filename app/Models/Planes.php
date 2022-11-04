<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Planes extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Planes';

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDPlan';

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

}