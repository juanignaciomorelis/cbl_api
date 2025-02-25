<?php

namespace App\Enums;

enum ReceiptStatusEnum: string
{
    use EnumValuesTrait;

    case Draft = 'borrador';

    case Issued = 'emitido';
}
