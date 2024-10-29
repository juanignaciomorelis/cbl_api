<?php

namespace App\Enums;

enum AffectedTypeEnum: string
{
    use EnumValuesTrait;

    case STOCK = 'Stock';
    case RESERVE = 'Reserva';
}
