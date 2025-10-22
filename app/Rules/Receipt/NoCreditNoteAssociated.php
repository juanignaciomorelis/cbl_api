<?php

namespace App\Rules\Receipt;

use App\Domain\DTO\InvoiceDTOInterface;
use App\Models\Receipt;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Database\Eloquent\Collection;

class NoCreditNoteAssociated implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(
        private readonly Collection $associatedNC,
        private readonly ?InvoiceDTOInterface $invoiceDTO = null,
        private readonly ?Receipt $receipt = null
    )
    {
        //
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
        if (empty($this->associatedNC)) {
            return true;
        }

        $totalNetAmount = $this->invoiceDTO->getSubTotalWithVAT() + $this->invoiceDTO->getTotalTaxes();

        if (($this->associatedNC->sum('ImporteTotalNeto') + $totalNetAmount) <= $this->receipt->ImporteTotalNeto) {
            return true;
        }

        return !$this->receipt->associatedReceipt()->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return void
     */
    public function message(): void
    {
    }
}
