<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CodigosPromocion extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'CodigosPromocion';

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDCodigoPromocion';

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;
}
