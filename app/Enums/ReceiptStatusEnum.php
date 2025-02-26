<?php

namespace App\Enums;

enum ReceiptStatusEnum: string
{
    use EnumValuesTrait;

    case Draft = 'B'; // Borrador

    case Issued = 'F'; // Facturado
}
