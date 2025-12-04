<?php

namespace App\Rules\Receipt;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Receipt;
use App\Repositories\Mssql\CurrencyRepository;
use App\Traits\AssociatedReceiptTrait;
use Illuminate\Contracts\Validation\Rule;

class CreditNoteTotalRule implements Rule
{
    use AssociatedReceiptTrait;

    public function __construct(
        private readonly ?int $currencyId = null,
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
    public function passes($attribute, $value): bool
    {
        if (empty($this->currencyId)) {
            return true;
        }

        $totalNetAmount = $this->invoiceDTO->getSubTotalWithVAT() + $this->invoiceDTO->getTotalTaxes();
        $secondaryCurrency = CurrencyRepository::getSecondaryCurrencyId();

        if ($totalNetAmount > $this->receipt->ImporteTotalNeto && $this->currencyId != $secondaryCurrency && $this->receipt->IDMoneda != $secondaryCurrency) {
            return false;
        }

        return true;
    }

    public function message()
    {
        // TODO: Implement message() method.
    }
}
