<?php

namespace App\Utilities;

use DateInterval;
use DateTime;

class DateParser
{
    public static function parse(string $date): DateTime
    {
        return self::parseDate($date);
    }

    public static function gte(DateTime $date1, DateTime $date2): bool
    {
        return $date1 >= $date2;
    }

    public static function gt(DateTime $date1, DateTime $date2): bool
    {
        return $date1 > $date2;
    }

    public static function lte(DateTime $date1, DateTime $date2): bool
    {
        return $date1 <= $date2;
    }

    public static function lt(DateTime $date1, DateTime $date2): bool
    {
        return $date1 < $date2;
    }

    /**
     * @throws \DateInvalidOperationException
     */
    public static function subDays(DateTime $date, int $days): DateTime
    {
        $interval = new DateInterval("P{$days}D");
        return $date->sub($interval);
    }

    private static function parseDate(string $date): DateTime
    {
        $formats = ["Y-m-d H:i:s.u", "Y-m-d H:i:s", "Y-m-d", "d/m/Y"];

        foreach ($formats as $format) {
            $parsedDate = DateTime::createFromFormat($format, $date);

            if ($parsedDate !== false && array_sum(DateTime::getLastErrors()) === 0) {
                return $parsedDate;
            }
        }

        throw new \InvalidArgumentException(sprintf(
            'Fecha inválida: "%s". Formato válido: día/mes/año. Ejemplo: 31/12/2024.',
            $date
        ));
    }
}
