<?php

namespace App\Repositories\Mssql;

use App\Models\Entry;
use App\Utilities\DateParser;

class EntryRepository
{
    public static function validateAccountingClosure(string $date): bool
    {
        $latestClosure = Entry::where('EsAsientoCierre', true)
            ->orderBy('Fecha', 'desc')
            ->first();

        if (! empty($latestClosure)) {
            return DateParser::parse($date)->lessThanOrEqualTo($latestClosure->Fecha);
        }

        return true;
    }
}