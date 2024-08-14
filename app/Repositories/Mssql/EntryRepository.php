<?php

namespace App\Repositories\Mssql;

use App\Models\Entry;
use Carbon\Carbon;

class EntryRepository
{
    public static function validateAccountingClosure(int $userId, Carbon $date): bool
    {
        $latestClosure = Entry::where('EsAsientoCierre', true)
            ->where('IDUsuario', $userId)
            ->orderBy('Fecha', 'desc')
            ->first();

        if ($latestClosure) {
            return $date->lessThanOrEqualTo($latestClosure->Fecha);
        }

        return false;
    }
}