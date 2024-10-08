<?php

namespace App\Enums;

use App\Domain\DTO\Ar\EnumValuesTrait;

enum ModeTypeEnum: string
{
    use EnumValuesTrait;

    case E = 'E'; // Electronic
    case T = 'T'; // counterfoil
    case O = 'O'; // Other
}
