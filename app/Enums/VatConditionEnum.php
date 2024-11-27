<?php

namespace App\Enums;

enum VatConditionEnum: string
{
    use EnumValuesTrait;

    case RI = 'Responsable Inscripto';
    case NI = 'Responsable NO inscripto';
    case MO = 'Monotributo';
    case EX = 'Exento';
    case NA = 'IVA No Alcanzado';
    case CF = 'Consumidor Final';

    public static function get(string $type)
    {
        return match ($type) {
            'RI' => self::RI,
            'NI' => self::NI,
            'MO' => self::MO,
            'EX' => self::EX,
            'NA' => self::NA,
            'CF' => self::CF,
            default => null,
        };
    }
}
