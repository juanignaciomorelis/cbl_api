<?php

namespace App\Enums;

use App\Domain\DTO\Ar\EnumValuesTrait;

enum ChannelEnum: string
{
    use EnumValuesTrait;

    case POS_OFFLINE = 'posoffline';
    case POS_WEB = 'posweb';
}
