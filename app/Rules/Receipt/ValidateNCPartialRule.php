<?php

namespace App\Rules\Receipt;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidateNCPartialRule implements Rule
{

    public function __construct(
        private readonly ?int $receiptId = null,
        private readonly ?InvoiceDTOInterface $invoiceDTO = null,
        private readonly ?Receipt $receipt = null
    )
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if (empty($this->receiptId)) {
            return true;
        }

        $associatedNC = resolve(ReceiptRepository::class)->associatedNCReceipts($this->receiptId, $this->receipt->IDComprobante);

        if (empty($associatedNC)) {
            return true;
        }

        $totalNetAmount = $this->invoiceDTO->getSubTotalWithVAT() + $this->invoiceDTO->getTotalTaxes();

        if (($associatedNC->sum('ImporteTotalNeto') + $totalNetAmount) > $this->receipt->ImporteTotalNeto) {
            return false;
        }

        return true;
    }

    public function message()
    {
    }
}
