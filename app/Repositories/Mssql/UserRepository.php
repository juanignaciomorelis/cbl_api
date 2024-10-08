<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;
use App\Utilities\DateParser;

class UserRepository
{
    /**
     * @param int $userId
     * @param string $country
     * @param string|null $date
     * @return bool
     */
    public function validateLoadLimitDate(int $userId, string $country, ?string $date): bool
    {
        if ($date) {
            $dateLimitLoad = Usuario::on($country)
                ->where('IDUsuario', $userId)
                ->value('FechaLimiteCarga');
            if ($dateLimitLoad) {
                return !DateParser::parse($date)->lt($dateLimitLoad);
            }
        }

        return true;
    }
}