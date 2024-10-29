<?php

namespace App\Rules\Receipt;

class ValidateAssociatedReceiptIssued extends ValidateAssociatedReceipt
{
    /**
     * Determine if the validation rule passes.
     *
     * @param string $attribute
     * @param mixed $value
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

        return !empty($this->findReceiptByTypes($point, $number));
    }
}
