<?php

namespace App\Repositories\Mssql;

use App\Models\AdminTasks;
use Illuminate\Support\Carbon;

class AdminTasksRepository
{
    public function create($country, $userName, $userDB)
    {
        AdminTasks::on($country)->create([
            'IDUsuario' => $userDB->IDUsuario,
            'Fecha' => Carbon::now(),
            'ComentarioInt' => $userDB->PorcentajeDescuento > 0
                               ? 'Baja'
                               : 'Baja. Se elimina descuento por baja. Desc anterior: ' . $userDB->PorcentajeDescuento,
            'Tipo' => 'Auditoria',
            'Usuario' => $userName
        ]);
    }
}