<?php

namespace App\Rules\Receipt;

class ValidateAssociatedReceiptType extends ValidateAssociatedReceipt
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
        if ($this->data['type'] === null) {
            return true;
        }

        $associatedReceiptSpace = $this->getAssociatedReceiptSpace($value);
        $manualType = '';

        if (count($associatedReceiptSpace) === 2) {
            $manualType = $associatedReceiptSpace[0];
        }

        [$typeA, $typeB] = $this->getReceiptType($this->data['type']);

        if ($manualType !== '' && $typeA !== $manualType && $typeB !== $manualType) {
            return false;
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return '';
    }
}
