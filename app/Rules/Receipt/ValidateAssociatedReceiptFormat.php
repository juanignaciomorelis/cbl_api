<?php

namespace App\Rules\Receipt;

use App\Traits\AssociatedReceiptTrait;
use Illuminate\Contracts\Validation\Rule;

class ValidateAssociatedReceiptFormat implements Rule
{
    use AssociatedReceiptTrait;

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        $receiptSpaces = $this->getAssociatedReceiptSpace($value);
        $receiptHyphenForValue = $this->getAssociatedReceiptHyphen($value);

        return $this->checkReceiptSpacesAndHyphens($receiptSpaces, $receiptHyphenForValue);
    }

    public function message()
    {

    }
}
