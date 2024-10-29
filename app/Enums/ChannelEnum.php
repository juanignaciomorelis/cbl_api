<?php

namespace App\Enums;

enum ChannelEnum: string
{
    use EnumValuesTrait;

    case POS_OFFLINE = 'posoffline';
    case POS_WEB = 'posweb';
}
