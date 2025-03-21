<?php

namespace App\Rules\Receipt;

use App\Traits\AssociatedReceiptTrait;
use Illuminate\Contracts\Validation\Rule;

class ValidateAssociatedReceiptType implements Rule
{
    use AssociatedReceiptTrait;

    public function __construct(private ?array $data = [])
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
        if (empty($this->data)) {
            return true;
        }

        if ($this->validateAssociatedReceiptSpace($value)) {
            $receiptSpace = $this->getAssociatedReceiptSpace($value);
            $allowedReceiptTypes = $this->getReceiptType($this->data['typeReceipt']);
            return $this->isReceiptTypeDisallowed($receiptSpace, $allowedReceiptTypes);
        }
        return true;
    }

    private function isReceiptTypeDisallowed(array $receiptSpace, array $allowedReceiptTypes): bool
    {
        foreach ($receiptSpace as $type) {
            return in_array($type, $allowedReceiptTypes);
        }
        return false;
    }

    public function message()
    {
    }
}
