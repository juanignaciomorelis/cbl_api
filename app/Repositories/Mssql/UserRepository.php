<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;
use App\Utilities\DateParser;

class UserRepository
{
    /**
     * @param string|null $date
     * @return bool
     */
    public function validateLoadLimitDate(?string $date): bool
    {
        if ($date) {
            $dateLimitLoad = Usuario::value('FechaLimiteCarga');
            if ($dateLimitLoad) {
                return !DateParser::lt(DateParser::parse($date), DateParser::parse($dateLimitLoad));
            }
        }

        return true;
    }

    /**
     * @param int $userId
     * @return bool
     */
    public function isRetentionAgent(int $userId): bool
    {
        return (bool)Usuario::find($userId)?->EsAgenteRetencion;
    }
}