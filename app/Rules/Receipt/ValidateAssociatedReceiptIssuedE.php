<?php

namespace App\Rules\Receipt;

use App\Models\Receipt;
use App\Traits\AssociatedReceiptTrait;
use Illuminate\Contracts\Validation\Rule;

class ValidateAssociatedReceiptIssuedE implements Rule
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

        if (empty($this->receipt)) {
            return true;
        }

        if ($this->receipt->Modo === 'E' && empty($this->receipt->FechaCAE)) {
            return false;
        }

        return true;
    }

    public function message()
    {
        // TODO: Implement message() method.
    }
}
