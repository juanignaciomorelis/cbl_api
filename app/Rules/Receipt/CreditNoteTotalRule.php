<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\CurrencyRepository;

class CreditNoteTotalRule extends ValidateAssociatedReceipt
{
    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if (empty($this->data)) {
            return true;
        }

        $spaces = $this->getAssociatedReceiptSpace($value);
        $hyphens = $this->getAssociatedReceiptHyphen($value);

        list($point, $number) = $this->extractPointAndNumber($spaces, $hyphens);

        $invoice = $this->findReceiptByTypes($point, $number);
        $totalNetAmount = $this->invoiceDTO->getSubTotalWithVAT() + $this->invoiceDTO->getTotalTaxes();

        $secondaryCurrency = CurrencyRepository::getSecondaryCurrencyId();

        if ($totalNetAmount > $invoice->ImporteTotalNeto && $this->data['currencyId'] != $secondaryCurrency && $invoice->IDMoneda != $secondaryCurrency) {
            return false;
        }

        return true;
    }
}
