<?php

namespace App\Rules\Receipt;

use App\Models\Receipt;
use Illuminate\Contracts\Validation\Rule;

class NoCreditNoteAssociated implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(private readonly ?Receipt $receipt)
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
