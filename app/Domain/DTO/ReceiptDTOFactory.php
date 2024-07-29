<?php

namespace App\Domain\DTO;

use App\Domain\DTO\Arg\CreditNoteNCADTO;
use App\Domain\DTO\Arg\CreditNoteNCBDTO;
use App\Domain\DTO\Arg\CreditNoteNCCDTO;
use App\Domain\DTO\Arg\CreditNoteNCEDTO;
use App\Domain\DTO\Arg\CreditNoteNCTDTO;
use App\Domain\DTO\Arg\InvoiceCOTDTO;
use App\Domain\DTO\Arg\InvoiceFCADTO;
use App\Domain\DTO\Arg\InvoiceFCBDTO;
use App\Domain\DTO\Arg\InvoiceFCCDTO;
use App\Domain\DTO\Arg\InvoiceFCEDTO;

class ReceiptDTOFactory
{
    public static function create(string $type, int $id, string $country): ReceiptDTOInterface
    {

        return match ($type) {
            'FCA' => new InvoiceFCADTO($id, $country),
            'FCB' => new InvoiceFCBDTO($id, $country),
            'FCC' => new InvoiceFCCDTO($id, $country),
            'FCE' => new InvoiceFCEDTO($id, $country),
            'COT' => new InvoiceCOTDTO($id, $country),
            'NCA' => new CreditNoteNCADTO($id, $country),
            'NCB' => new CreditNoteNCBDTO($id, $country),
            'NCC' => new CreditNoteNCCDTO($id, $country),
            'NCE' => new CreditNoteNCEDTO($id, $country),
            'NCT' => new CreditNoteNCTDTO($id, $country),
        };
    }
}