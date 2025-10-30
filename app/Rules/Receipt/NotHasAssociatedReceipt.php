<?php

namespace App\Rules\Receipt;

use App\Repositories\Mssql\ReceiptRepository;
use Illuminate\Contracts\Validation\Rule;

class NotHasAssociatedReceipt implements Rule
{

    /**
     * Create a new rule instance.
     *
     * @param ReceiptRepository $receiptRepository
     * @return void
     */
    public function __construct(private readonly ReceiptRepository $receiptRepository)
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
        $receipt = $this->receiptRepository->getAssociatedReceipt($value);
        return !$receipt;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return 'The credit note already exists.';
    }
}
