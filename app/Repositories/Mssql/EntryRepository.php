<?php

namespace App\Repositories\Mssql;

use App\Models\Seat;
use App\Utilities\DateParser;

class EntryRepository
{
    public static function validateAccountingClosure(string $date): bool
    {
        $latestClosure = Seat::where('EsAsientoCierre', true)
            ->orderBy('Fecha', 'desc')
            ->first();

        if (!empty($latestClosure)) {
            return DateParser::lte(DateParser::parse($date), DateParser::parse($latestClosure->Fecha));
        }

        return true;
    }
}