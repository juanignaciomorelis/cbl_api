<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;
use App\Utilities\DateParser;

class UserRepository
{

    /**
     * @param int $userId
     * @return bool
     */
    public function isRetentionAgent(int $userId): bool
    {
        return (bool)Usuario::find($userId)?->EsAgenteRetencion;
    }
}