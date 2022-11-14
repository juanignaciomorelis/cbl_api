<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Formularios extends Model
{
    use HasFactory;

    protected $table = 'Formularios';

    protected $primaryKey = 'IDFormulario';

    public function plan()
    {
        return $this->hasOne(Planes::class, 'IDPlan', 'IDPlan');
    }
}
