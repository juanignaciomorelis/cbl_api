<?php

namespace App\Rules\Receipt;

use App\Models\Receipt;
use App\Traits\AssociatedReceiptTrait;
use Illuminate\Contracts\Validation\Rule;

class ValidateAssociatedReceiptIssued implements Rule
{
    use AssociatedReceiptTrait;

    public function __construct(private readonly ?Receipt $receipt = null)
    {

    }

    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        return !empty($this->receipt);
    }

    public function message()
    {
        // TODO: Implement message() method.
    }
}
