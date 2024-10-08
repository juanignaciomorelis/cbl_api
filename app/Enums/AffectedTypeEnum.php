<?php

namespace App\Enums;

use App\Domain\DTO\Ar\EnumValuesTrait;

enum AffectedTypeEnum: string
{
    use EnumValuesTrait;

    case STOCK = 'Stock';
    case RESERVE = 'Reserva';
}
