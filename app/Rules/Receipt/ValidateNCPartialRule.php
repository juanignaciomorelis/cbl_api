<?php

namespace App\Rules\Receipt;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Receipt;
use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;

class ValidateNCPartialRule implements Rule
{

    public function __construct(
        private readonly array $data = [],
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
        $associatedNC = resolve(ReceiptRepository::class)->associatedNCReceipts($this->data['id'] ?? null, $this->receipt->IDComprobante);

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
