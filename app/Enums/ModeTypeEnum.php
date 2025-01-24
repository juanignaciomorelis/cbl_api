<?php

namespace App\Enums;

enum ModeTypeEnum: string
{
    use EnumValuesTrait;

    case E = 'E'; // Electronic
    case T = 'T'; // counterfoil
    case O = 'O'; // Other
}
