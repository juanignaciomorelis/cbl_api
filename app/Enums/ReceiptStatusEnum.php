<?php

namespace App\Enums;

enum ReceiptStatusEnum: string
{
    use EnumValuesTrait;

    case Draft = 'BORRADOR';

    case Issued = 'EMITIDO';
}
