<?php

namespace App\Enums;

enum DocumentTypeEnum: string
{
    use EnumValuesTrait;
    case CUIT = 'CUIT';
    case DNI = 'DNI';
}
