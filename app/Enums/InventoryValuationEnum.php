<?php

namespace App\Enums;

enum InventoryValuationEnum: int
{
    use EnumValuesTrait;

    case PPP = 1;
    case FIFO = 2;
    case LIFO = 3;
}
