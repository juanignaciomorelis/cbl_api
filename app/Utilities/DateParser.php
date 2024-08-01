<?php

namespace App\Utilities;

use Carbon\Carbon;

class DateParser
{
    public static function parse(string $date): Carbon
    {
        return self::parseDate($date);
    }

    private static function parseDate(string $date): Carbon
    {
        $formats = ["Y-m-d H:i:s", "Y-m-d", "d/m/Y"];

        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $date);
            } catch (\Exception $e) {
                continue;
            }
        }

        throw new \InvalidArgumentException("Invalid date format: $date");
    }
}