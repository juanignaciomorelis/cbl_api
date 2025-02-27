<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;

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

    /**
     * @param int $userId
     * @return Usuario|null
     */
    public function getById(int $userId): ?Usuario
    {
        return Usuario::find($userId);
    }
}